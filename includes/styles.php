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
        'helsingborg' => [
            'id' => 'helsingborg',
            'label' => 'Helsingborg',
            'description' => 'Helsingborg navy #1b365d on white. Upload the city logo if you are allowed to use it.',
            'builtin' => true,
            'module' => '#1b365d',
            'background' => '#ffffff',
            'eye' => '#1b365d',
            'shape' => 'square',
            'margin' => 4,
            'logo' => '',
        ],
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
