<?php

declare(strict_types=1);

if (!defined('YOURLS_ABSPATH') && !defined('QRS_TESTING')) {
    http_response_code(403);
    exit;
}

function qrs_jus_logo_svg(): string
{
    return <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 128 72" role="img">
<title>lJUS, JOAKIMUS</title>
<g fill="#c6a15b">
<rect x="14" y="6" width="2" height="10"/>
<rect x="8" y="10" width="14" height="2"/>
<rect x="10" y="8" width="2" height="8" transform="rotate(-35 11 12)"/>
<rect x="18" y="8" width="2" height="8" transform="rotate(35 19 12)"/>
</g>
<rect x="12" y="20" width="6" height="28" fill="#0a2342"/>
<ellipse cx="15" cy="18" rx="4" ry="5" fill="#c6a15b"/>
<text x="24" y="46" fill="#0a2342" font-family="Georgia, serif" font-size="28">JUS</text>
<text x="12" y="64" fill="#0a2342" font-family="Georgia, serif" font-size="9" letter-spacing="1.5">JOAKIMUS</text>
</svg>
SVG;
}

/**
 * @return array<string, array<string, mixed>>
 */
function qrs_builtin_styles(): array
{
    return [
        'plain' => [
            'id' => 'plain',
            'label' => 'Plain',
            'description' => 'Black modules on white. This is the unchanged default.',
            'builtin' => true,
            'module' => '#000000',
            'background' => '#ffffff',
            'eye' => '#000000',
            'shape' => 'square',
            'margin' => 4,
            'logo' => '',
        ],
        'jus' => [
            'id' => 'jus',
            'label' => 'JUS',
            'description' => 'Navy modules on white, with a gold accent only in the JOAKIMUS mark.',
            'builtin' => true,
            'module' => '#0a2342',
            'background' => '#ffffff',
            'eye' => '#0a2342',
            'shape' => 'square',
            'margin' => 4,
            'logo' => qrs_jus_logo_svg(),
        ],
        'helsingborg' => qrs_helsingborg_style(
            'helsingborg',
            'Helsingborg Marinblå',
            'Navy #1b365d modules on white, with the city shield in the same navy.',
            '#1b365d',
            '#ffffff'
        ),
        'helsingborg-vinrod' => qrs_helsingborg_style(
            'helsingborg-vinrod',
            'Helsingborg Vinröd',
            'Wine #76232f modules on white, with the city shield in the same wine.',
            '#76232f',
            '#ffffff'
        ),
        'helsingborg-ljusbla' => qrs_helsingborg_style(
            'helsingborg-ljusbla',
            'Helsingborg Ljusblå',
            'Navy #1b365d modules on light blue #e1ebf7, with the shield in navy.',
            '#1b365d',
            '#e1ebf7'
        ),
        'helsingborg-rosa' => qrs_helsingborg_style(
            'helsingborg-rosa',
            'Helsingborg Rosa',
            'Wine #76232f modules on pink #fddde5, with the shield in wine.',
            '#76232f',
            '#fddde5'
        ),
    ];
}

/**
 * @return array<string, mixed>
 */
function qrs_helsingborg_style(string $id, string $label, string $description, string $module, string $background): array
{
    $mask = qrs_helsingborg_marks_dir() . '/shield-mask.png';

    return [
        'id' => $id,
        'label' => $label,
        'description' => $description,
        'builtin' => true,
        'module' => $module,
        'background' => $background,
        'eye' => $module,
        'logo_color' => $module,
        'shape' => 'square',
        'margin' => 4,
        'logo' => qrs_helsingborg_logo($module),
        'logo_mask' => is_file($mask) ? $mask : '',
        'logo_w' => 9,
        'logo_h' => 13,
    ];
}

function qrs_helsingborg_marks_dir(): string
{
    $root = defined('QRS_PLUGIN_DIR') ? QRS_PLUGIN_DIR : dirname(__DIR__);

    return $root . '/optional/helsingborg-marks';
}

function qrs_helsingborg_logo(string $hex): string
{
    $file = qrs_helsingborg_marks_dir() . '/shield.svg';
    if (!is_file($file)) {
        return '';
    }
    $svg = file_get_contents($file);
    $color = qrs_normalize_hex($hex);
    if (!is_string($svg) || $color === null) {
        return '';
    }

    return str_replace('#000000', $color, $svg);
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
    if (!$allowBuiltinId && isset(qrs_builtin_styles()[$id])) {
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
