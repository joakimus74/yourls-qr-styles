<?php

declare(strict_types=1);

if (!defined('YOURLS_ABSPATH') && !defined('QRS_TESTING')) {
    http_response_code(403);
    exit;
}

/**
 * Neutral built-in styles. Site-specific marks are added by another plugin
 * through the qrs_extra_styles filter and are not part of this package.
 *
 * @return array<string, array<string, mixed>>
 */
function qrs_builtin_styles(): array
{
    return [
        'plain' => qrs_color_style('plain', 'Plain', 'Black modules on white. This is the unchanged default.', '#000000', '#ffffff'),
        'navy' => qrs_color_style('navy', 'Navy', 'Dark navy modules on white.', '#0a2342', '#ffffff'),
        'wine' => qrs_color_style('wine', 'Wine', 'Wine modules on white.', '#76232f', '#ffffff'),
        'light-blue' => qrs_color_style('light-blue', 'Light blue', 'Navy modules on a light blue ground.', '#1b365d', '#e1ebf7'),
        'rose' => qrs_color_style('rose', 'Rose', 'Wine modules on a rose ground.', '#76232f', '#fddde5'),
    ];
}

/**
 * Built-in styles plus any pack registered on qrs_extra_styles.
 * Pack styles are locked the same way as built-ins.
 *
 * @return array<string, array<string, mixed>>
 */
function qrs_locked_styles(): array
{
    $styles = qrs_builtin_styles();
    foreach (qrs_collect_extra_styles() as $id => $style) {
        if (!isset($styles[$id])) {
            $styles[$id] = $style;
        }
    }

    return $styles;
}

/**
 * @return array<string, array<string, mixed>>
 */
function qrs_collect_extra_styles(): array
{
    if (!function_exists('yourls_apply_filter')) {
        return [];
    }
    $extra = yourls_apply_filter('qrs_extra_styles', []);
    if (!is_array($extra)) {
        return [];
    }
    $clean = [];
    foreach ($extra as $id => $style) {
        if (!is_string($id) || !is_array($style)) {
            continue;
        }
        $id = strtolower($id);
        if (!preg_match('/^[a-z0-9][a-z0-9-]{0,40}$/', $id) || isset(qrs_builtin_styles()[$id])) {
            continue;
        }
        $module = qrs_normalize_hex((string) ($style['module'] ?? ''));
        $background = qrs_normalize_hex((string) ($style['background'] ?? ''));
        $eyeInput = trim((string) ($style['eye'] ?? ''));
        $eye = $eyeInput === '' ? $module : qrs_normalize_hex($eyeInput);
        if ($module === null || $background === null || $eye === null) {
            continue;
        }
        $logoColor = isset($style['logo_color']) ? qrs_normalize_hex((string) $style['logo_color']) : null;
        $contrast = qrs_style_contrast($module, $background, $eye, $logoColor);
        if (!$contrast['pass']) {
            continue;
        }
        $logo = (string) ($style['logo'] ?? '');
        if ($logo !== '') {
            $logo = qrs_sanitize_svg($logo);
        }
        $shape = (string) ($style['shape'] ?? 'square');
        if (!in_array($shape, ['square', 'rounded', 'dot'], true)) {
            $shape = 'square';
        }
        $margin = (int) ($style['margin'] ?? 4);
        if ($margin < 2 || $margin > 8) {
            $margin = 4;
        }
        $clean[$id] = [
            'id' => $id,
            'label' => trim((string) ($style['label'] ?? $id)) ?: $id,
            'description' => trim((string) ($style['description'] ?? '')),
            'builtin' => true,
            'pack' => true,
            'module' => $module,
            'background' => $background,
            'eye' => $eye,
            'logo_color' => $logoColor,
            'shape' => $shape,
            'margin' => $margin,
            'logo' => $logo,
            'logo_mask' => is_string($style['logo_mask'] ?? null) ? (string) $style['logo_mask'] : '',
            'logo_w' => (int) ($style['logo_w'] ?? 9),
            'logo_h' => (int) ($style['logo_h'] ?? 9),
        ];
    }

    return $clean;
}

/**
 * @return array<string, mixed>
 */
function qrs_color_style(string $id, string $label, string $description, string $module, string $background): array
{
    return [
        'id' => $id,
        'label' => $label,
        'description' => $description,
        'builtin' => true,
        'module' => $module,
        'background' => $background,
        'eye' => $module,
        'shape' => 'square',
        'margin' => 4,
        'logo' => '',
    ];
}

/**
 * @param array<string, mixed> $input
 * @return array{ok: bool, errors: list<array{field: string, message: string}>, style: array<string, mixed>, contrast: array{module: float, eye: float, pass: bool}}
 */
function qrs_validate_style(array $input, bool $allowBuiltinId = false): array
{
    $errors = [];
    $id = strtolower(trim((string) ($input['id'] ?? $input['name'] ?? '')));
    if (!preg_match('/^[a-z0-9][a-z0-9-]{0,40}$/', $id)) {
        $errors[] = ['field' => 'qrs-name', 'message' => 'Use a short name of letters, numbers, and hyphens.'];
    }
    if (!$allowBuiltinId && isset(qrs_locked_styles()[$id])) {
        $errors[] = ['field' => 'qrs-name', 'message' => 'That name is reserved for a built-in style.'];
    }
    $module = qrs_normalize_hex((string) ($input['module'] ?? ''));
    $background = qrs_normalize_hex((string) ($input['background'] ?? ''));
    $eyeInput = trim((string) ($input['eye'] ?? ''));
    $eye = $eyeInput === '' ? $module : qrs_normalize_hex($eyeInput);
    if ($module === null) {
        $errors[] = ['field' => 'qrs-module', 'message' => 'Enter a module colour as a hex value, such as #1b365d.'];
    }
    if ($background === null) {
        $errors[] = ['field' => 'qrs-background', 'message' => 'Enter a background colour as a hex value.'];
    }
    if ($eye === null) {
        $errors[] = ['field' => 'qrs-eye', 'message' => 'Enter an eye colour as a hex value, or leave it empty to match the modules.'];
    }
    $shape = (string) ($input['shape'] ?? 'square');
    if (!in_array($shape, ['square', 'rounded', 'dot'], true)) {
        $errors[] = ['field' => 'qrs-shape', 'message' => 'Choose square, rounded, or dot modules.'];
    }
    $margin = (int) ($input['margin'] ?? 4);
    if ($margin < 2 || $margin > 8) {
        $errors[] = ['field' => 'qrs-margin', 'message' => 'The quiet zone must be from 2 to 8 modules.'];
        $margin = 4;
    }
    $contrast = ['module' => 0.0, 'eye' => 0.0, 'pass' => false];
    if ($module !== null && $background !== null && $eye !== null) {
        $contrast = qrs_style_contrast($module, $background, $eye);
        if (!$contrast['pass']) {
            $errors[] = [
                'field' => 'qrs-module',
                'message' => sprintf(
                    'Contrast is too low to save. Modules are %.2f:1 and eyes are %.2f:1. Both must be at least 7:1.',
                    $contrast['module'],
                    $contrast['eye']
                ),
            ];
        }
    }
    $label = trim(preg_replace('/[\x00-\x1F\x7F]/', '', (string) ($input['label'] ?? $id)) ?? $id);
    if ($label === '') {
        $errors[] = ['field' => 'qrs-label', 'message' => 'Enter a label people can read.'];
    }
    if (strlen($label) > 80) {
        $label = substr($label, 0, 80);
    }
    $description = trim(preg_replace('/[\x00-\x1F\x7F]/', '', (string) ($input['description'] ?? '')) ?? '');
    if (strlen($description) > 240) {
        $description = substr($description, 0, 240);
    }
    $logo = (string) ($input['logo'] ?? '');
    if ($logo !== '') {
        $logo = qrs_sanitize_svg($logo);
        if ($logo === '') {
            $errors[] = ['field' => 'qrs-logo', 'message' => 'The logo SVG was empty or not safe to keep.'];
        } elseif ($background !== null) {
            $paintError = qrs_logo_paint_failure($logo, $background);
            if ($paintError !== null) {
                $contrast['pass'] = false;
                $errors[] = ['field' => 'qrs-logo', 'message' => $paintError];
            }
            foreach (qrs_svg_paints($logo) as $paint) {
                $contrast['logo'] = round(qrs_contrast_ratio($paint, $background), 2);
            }
        }
    }

    return [
        'ok' => $errors === [],
        'errors' => $errors,
        'style' => [
            'id' => $id,
            'label' => $label,
            'description' => $description,
            'builtin' => false,
            'module' => $module ?? '#000000',
            'background' => $background ?? '#ffffff',
            'eye' => $eye ?? ($module ?? '#000000'),
            'shape' => $shape,
            'margin' => $margin,
            'logo' => $logo,
        ],
        'contrast' => $contrast,
    ];
}

/**
 * @return list<string>
 */
function qrs_logo_paint_failure(string $svg, string $background): ?string
{
    foreach (qrs_svg_paints($svg) as $paint) {
        $ratio = qrs_contrast_ratio($paint, $background);
        if ($ratio + 0.001 < 7) {
            return sprintf('Logo colour %s is %.2f:1 against the background. Every logo colour must be at least 7:1.', $paint, $ratio);
        }
    }

    return null;
}

/**
 * @return list<string>
 */
function qrs_svg_paints(string $svg): array
{
    $paints = [];
    if (preg_match_all('/(?:fill|stroke)\s*=\s*"([^"]+)"/i', $svg, $matches)) {
        foreach ($matches[1] as $paint) {
            $paint = strtolower(trim($paint));
            if ($paint === 'none' || $paint === 'transparent') {
                continue;
            }
            $hex = qrs_normalize_hex($paint);
            if ($hex === null && $paint === 'black') {
                $hex = '#000000';
            }
            if ($hex === null && $paint === 'white') {
                $hex = '#ffffff';
            }
            if ($hex !== null) {
                $paints[$hex] = $hex;
            }
        }
    }

    return array_values($paints);
}
