<?php

declare(strict_types=1);

define('QRS_TESTING', true);

$qrsRoot = dirname(__DIR__);
require $qrsRoot . '/includes/contrast.php';
require $qrsRoot . '/includes/sanitize.php';
require $qrsRoot . '/includes/styles.php';
require $qrsRoot . '/includes/render.php';
require $qrsRoot . '/includes/i18n.php';
require $qrsRoot . '/includes/admin.php';

foreach (['contrast.php', 'sanitize.php', 'styles.php', 'render.php', 'store.php', 'i18n.php', 'api.php', 'admin.php', 'plugin.php'] as $file) {
    $path = $file === 'plugin.php' ? $qrsRoot . '/plugin.php' : $qrsRoot . '/includes/' . $file;
    $lint = shell_exec('php -l ' . escapeshellarg($path) . ' 2>&1');
    check(is_string($lint) && str_contains($lint, 'No syntax errors'), 'qr-styles syntax ' . $file);
}

foreach (qrs_builtin_styles() as $id => $style) {
    $logoColor = isset($style['logo_color']) ? (string) $style['logo_color'] : null;
    $contrast = qrs_style_contrast($style['module'], $style['background'], $style['eye'], $logoColor);
    $logoNote = isset($contrast['logo']) ? ' / logo ' . $contrast['logo'] . ':1' : '';
    check($contrast['pass'], $id . ' built-in contrast ' . $contrast['module'] . ':1 / ' . $contrast['eye'] . ':1' . $logoNote);
    check(($style['logo'] ?? '') === '', $id . ' has no built-in logo');
}

$low = qrs_validate_style([
    'id' => 'pale',
    'label' => 'Pale',
    'module' => '#0072ce',
    'background' => '#ffffff',
    'eye' => '#da291c',
    'shape' => 'square',
    'margin' => 4,
]);
check($low['ok'] === false, 'a style below 7:1 is refused');
check(str_contains($low['errors'][0]['message'], '7:1'), 'the refusal names the 7:1 rule');

$paleLogo = qrs_validate_style([
    'id' => 'pale-logo',
    'label' => 'Pale logo',
    'module' => '#1b365d',
    'background' => '#ffffff',
    'logo' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"><rect width="10" height="10" fill="#da291c"/></svg>',
]);
check($paleLogo['ok'] === false && str_contains($paleLogo['errors'][0]['message'], '7:1'), 'a logo colour below 7:1 is refused');

$ok = qrs_validate_style([
    'id' => 'ink',
    'label' => 'Ink',
    'module' => '#1b365d',
    'background' => '#ffffff',
    'shape' => 'dot',
    'margin' => 4,
]);
check($ok['ok'] === true && $ok['style']['eye'] === '#1b365d', 'an empty eye colour copies the module colour');

$reserved = qrs_validate_style(['id' => 'navy', 'label' => 'Copy', 'module' => '#000000', 'background' => '#ffffff']);
check($reserved['ok'] === false, 'built-in names cannot be reused');

$dirty = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"><script>alert(1)</script><rect width="10" height="10" fill="#000000" onclick="alert(1)"/></svg>';
$clean = qrs_sanitize_svg($dirty);
check($clean !== '' && !str_contains(strtolower($clean), 'script') && !str_contains(strtolower($clean), 'onclick'), 'SVG uploads lose scripts and event handlers');
check(qrs_sanitize_svg('<svg xmlns="http://www.w3.org/2000/svg"><image href="https://evil.example/a.png"/></svg>') === '' || !str_contains(qrs_sanitize_svg('<svg xmlns="http://www.w3.org/2000/svg"><rect width="1" height="1" fill="url(https://evil.example/a)"/></svg>'), 'url('), 'external SVG references are removed');

$samples = dirname(__DIR__) . '/docs/samples';
if (!is_dir($samples)) {
    mkdir($samples, 0755, true);
}
foreach (qrs_builtin_styles() as $id => $style) {
    $svg = qrs_render_qr($style, 'https://example.com/' . $id, 'svg', 6, $id);
    $png = qrs_render_qr($style, 'https://example.com/' . $id, 'png', 8, $id);
    check(($svg['mime'] ?? '') === 'image/svg+xml' && str_contains((string) ($svg['body'] ?? ''), '<svg'), $id . ' renders SVG');
    check(($png['mime'] ?? '') === 'image/png' && str_starts_with((string) ($png['body'] ?? ''), "\x89PNG"), $id . ' renders PNG');
    file_put_contents($samples . '/' . $id . '.svg', $svg['body']);
    file_put_contents($samples . '/' . $id . '.png', $png['body']);
    if (is_executable('/usr/bin/zbarimg')) {
        $pngScan = shell_exec('zbarimg --raw --quiet ' . escapeshellarg($samples . '/' . $id . '.png') . ' 2>/dev/null');
        check(trim((string) $pngScan) === 'https://example.com/' . $id, $id . ' PNG decodes to the payload');
        $svgScan = shell_exec('zbarimg --raw --quiet ' . escapeshellarg($samples . '/' . $id . '.svg') . ' 2>/dev/null');
        check(trim((string) $svgScan) === 'https://example.com/' . $id, $id . ' SVG decodes to the payload');
    }
}

$html = qrs_render_admin([
    'lang' => 'en',
    'action' => 'plugins.php?page=qr_styles',
    'plugins_url' => 'plugins.php',
    'nonce' => 'nonce',
    'errors' => [['field' => 'qrs-module', 'message' => 'Contrast is too low.']],
    'status' => '',
    'preview' => '',
    'values' => ['name' => 'ink', 'module' => '#0072ce'],
    'styles' => array_map(static function (array $style): array {
        $style['contrast'] = qrs_style_contrast(
            $style['module'],
            $style['background'],
            $style['eye'],
            isset($style['logo_color']) ? (string) $style['logo_color'] : null
        );
        return $style;
    }, qrs_builtin_styles()),
    'default' => 'plain',
    'gd' => true,
]);
check(str_contains($html, 'lang="en"') && str_contains($html, 'role="alert"'), 'the admin page sets language and announces errors');
check(str_contains($html, '<fieldset>') && str_contains($html, '<legend>'), 'shape choices use a fieldset');
check(!str_contains($html, 'tabindex="1"'), 'the admin page does not use a positive tabindex');
preg_match_all('/<input\b(?![^>]*type="hidden")[^>]*>/', $html, $inputs);
foreach ($inputs[0] as $tag) {
    if (!preg_match('/\bid="([^"]+)"/', $tag, $id)) {
        check(false, 'input has an id: ' . $tag);
        continue;
    }
    check(str_contains($html, 'for="' . $id[1] . '"'), 'label for ' . $id[1]);
}
$sv = qrs_strings()['sv']['title'];
check($sv === 'QR-stilar', 'Swedish UI strings exist');

$GLOBALS['qrs_test_pack'] = [
    'sample-pack' => [
        'label' => 'Sample pack',
        'description' => 'A neutral style added by another plugin.',
        'module' => '#0a2342',
        'background' => '#ffffff',
        'eye' => '#0a2342',
        'logo_color' => '#0a2342',
        'shape' => 'square',
        'margin' => 4,
        'logo' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"><rect width="10" height="10" fill="#0a2342"/></svg>',
        'logo_w' => 7,
        'logo_h' => 7,
    ],
    'pale-pack' => [
        'label' => 'Pale pack',
        'module' => '#0072ce',
        'background' => '#ffffff',
        'eye' => '#da291c',
    ],
];

function yourls_apply_filter(string $hook, mixed $value): mixed
{
    if ($hook !== 'qrs_extra_styles' || !is_array($value) || !is_array($GLOBALS['qrs_test_pack'] ?? null)) {
        return $value;
    }

    return array_merge($value, $GLOBALS['qrs_test_pack']);
}

$locked = qrs_locked_styles();
check(isset($locked['sample-pack']) && str_contains((string) $locked['sample-pack']['logo'], '#0a2342'), 'a style pack registers through the filter');
check(!isset($locked['pale-pack']), 'a pack style below 7:1 is ignored');
$packed = qrs_render_qr($locked['sample-pack'], 'https://example.com/sample-pack', 'png', 8, 'sample-pack');
check(($packed['mime'] ?? '') === 'image/png', 'a pack style renders PNG');
if (is_executable('/usr/bin/zbarimg')) {
    $packedFile = sys_get_temp_dir() . '/qrs-sample-pack.png';
    file_put_contents($packedFile, $packed['body']);
    $packedScan = shell_exec('zbarimg --raw --quiet ' . escapeshellarg($packedFile) . ' 2>/dev/null');
    check(trim((string) $packedScan) === 'https://example.com/sample-pack', 'a pack style PNG decodes to the payload');
}
