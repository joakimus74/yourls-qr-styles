<?php

declare(strict_types=1);

if (!defined('YOURLS_ABSPATH') && !defined('QRS_TESTING')) {
    http_response_code(403);
    exit;
}

function qrs_load_qr_library(): bool
{
    if (class_exists('chillerlan\\QRCode\\QRCode')) {
        return true;
    }
    $path = (defined('QRS_PLUGIN_DIR') ? QRS_PLUGIN_DIR : dirname(__DIR__)) . '/vendor/autoload.php';
    if (is_file($path)) {
        require_once $path;
    }

    return class_exists('chillerlan\\QRCode\\QRCode');
}

/**
 * @param array<string, mixed> $style
 * @return array{mime: string, body: string, filename: string}|array{error: string}
 */
function qrs_render_qr(array $style, string $payload, string $format, int $scale = 6, string $filename = 'qr'): array
{
    if (!qrs_load_qr_library()) {
        return ['error' => 'The QR library is missing from this plugin.'];
    }
    if (!in_array($format, ['svg', 'png'], true)) {
        return ['error' => 'Format must be svg or png.'];
    }
    if ($format === 'png' && !function_exists('imagecreatetruecolor')) {
        return ['error' => 'PNG needs the PHP GD extension. Ask for SVG instead.'];
    }
    $logo = (string) ($style['logo'] ?? '');
    $ecc = $logo !== '' ? 'H' : 'M';
    $margin = max(2, min(8, (int) ($style['margin'] ?? 4)));
    $scale = max(1, min(12, $scale));
    try {
        $matrix = qrs_matrix(
            $payload,
            $margin,
            $ecc,
            $logo !== '',
            (int) ($style['logo_w'] ?? 9),
            (int) ($style['logo_h'] ?? 9)
        );
    } catch (Throwable $e) {
        return ['error' => 'The QR code could not be built.'];
    }
    $body = $format === 'png'
        ? qrs_draw_png($matrix, $style, $scale, $logo)
        : qrs_draw_svg($matrix, $style, $logo, $payload, $scale);
    if ($body === '') {
        return ['error' => 'The QR code could not be drawn.'];
    }
    $safe = preg_replace('/[^a-z0-9-]+/', '-', strtolower($filename)) ?: 'qr';
    $safe = trim($safe, '-') ?: 'qr';

    return [
        'mime' => $format === 'png' ? 'image/png' : 'image/svg+xml',
        'body' => $body,
        'filename' => $safe . '.' . $format,
    ];
}

function qrs_matrix(string $payload, int $margin, string $ecc, bool $logo, int $logoW = 9, int $logoH = 9): chillerlan\QRCode\Data\QRMatrix
{
    $levels = [
        'L' => chillerlan\QRCode\Common\EccLevel::L,
        'M' => chillerlan\QRCode\Common\EccLevel::M,
        'Q' => chillerlan\QRCode\Common\EccLevel::Q,
        'H' => chillerlan\QRCode\Common\EccLevel::H,
    ];
    $logoW = max(5, min(15, $logoW));
    $logoH = max(5, min(17, $logoH));
    $options = new chillerlan\QRCode\QROptions([
        'eccLevel' => $levels[$ecc] ?? $levels['M'],
        'addQuietzone' => true,
        'quietzoneSize' => $margin,
        'addLogoSpace' => $logo,
        'logoSpaceWidth' => $logo ? $logoW : 0,
        'logoSpaceHeight' => $logo ? $logoH : 0,
    ]);
    $qr = new chillerlan\QRCode\QRCode($options);

    return $qr->addByteSegment($payload)->getQRMatrix();
}

/**
 * @param array<string, mixed> $style
 */
function qrs_draw_svg(chillerlan\QRCode\Data\QRMatrix $matrix, array $style, string $logo, string $payload, int $scale = 6): string
{
    $size = $matrix->size();
    $pixels = $size * max(1, $scale);
    $background = (string) $style['background'];
    $groups = [];
    for ($y = 0; $y < $size; $y++) {
        for ($x = 0; $x < $size; $x++) {
            $type = $matrix->get($x, $y);
            if (!qrs_module_is_dark($type)) {
                continue;
            }
            $color = qrs_module_is_eye($type) ? (string) $style['eye'] : (string) $style['module'];
            $groups[$color][] = qrs_module_path($x, $y, (string) $style['shape'], qrs_module_is_eye($type));
        }
    }
    $logoMarkup = '';
    if ($logo !== '') {
        $logoMarkup = qrs_logo_svg_group(
            $logo,
            $size,
            (int) ($style['logo_w'] ?? 9),
            (int) ($style['logo_h'] ?? 9)
        );
    }
    $title = htmlspecialchars('QR code for ' . $payload, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    return '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
        . '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $size . ' ' . $size . '" width="' . $pixels . '" height="' . $pixels . '" role="img">'
        . '<title>' . $title . '</title>'
        . '<path fill="' . $background . '" d="M0 0 h' . $size . ' v' . $size . ' h-' . $size . 'Z"/>'
        . qrs_path_groups($groups)
        . $logoMarkup
        . '</svg>';
}

/**
 * @param array<string, list<string>> $groups
 */
function qrs_path_groups(array $groups): string
{
    $markup = '';
    foreach ($groups as $color => $parts) {
        $markup .= '<path fill="' . $color . '" d="' . implode(' ', $parts) . '"/>';
    }

    return $markup;
}

function qrs_module_path(int $x, int $y, string $shape, bool $eye): string
{
    if ($eye || $shape === 'square') {
        return 'M' . $x . ' ' . $y . ' h1 v1 h-1Z';
    }
    if ($shape === 'rounded') {
        $r = 0.28;

        return 'M' . ($x + $r) . ' ' . $y
            . ' H' . ($x + 1 - $r)
            . ' A' . $r . ' ' . $r . ' 0 0 1 ' . ($x + 1) . ' ' . ($y + $r)
            . ' V' . ($y + 1 - $r)
            . ' A' . $r . ' ' . $r . ' 0 0 1 ' . ($x + 1 - $r) . ' ' . ($y + 1)
            . ' H' . ($x + $r)
            . ' A' . $r . ' ' . $r . ' 0 0 1 ' . $x . ' ' . ($y + 1 - $r)
            . ' V' . ($y + $r)
            . ' A' . $r . ' ' . $r . ' 0 0 1 ' . ($x + $r) . ' ' . $y . ' Z';
    }
    $cx = $x + 0.5;
    $cy = $y + 0.5;
    $r = 0.42;

    return 'M' . ($cx - $r) . ' ' . $cy
        . ' a' . $r . ' ' . $r . ' 0 1 0 ' . ($r * 2) . ' 0'
        . ' a' . $r . ' ' . $r . ' 0 1 0 -' . ($r * 2) . ' 0 Z';
}

function qrs_logo_svg_group(string $logo, int $size, int $modW = 9, int $modH = 9): string
{
    $safe = qrs_sanitize_svg($logo);
    if ($safe === '') {
        return '';
    }
    $modW = max(5, $modW);
    $modH = max(5, $modH);
    $startX = (int) floor(($size - $modW) / 2);
    $startY = (int) floor(($size - $modH) / 2);
    $view = '0 0 128 72';
    if (preg_match('/viewBox="([^"]+)"/', $safe, $match) && qrs_svg_attribute_is_safe('viewbox', $match[1])) {
        $view = $match[1];
    }

    return '<g transform="translate(' . $startX . ' ' . $startY . ')">'
        . '<svg x="0" y="0" width="' . $modW . '" height="' . $modH . '" viewBox="' . $view . '">'
        . qrs_svg_inner($safe)
        . '</svg></g>';
}

function qrs_svg_inner(string $svg): string
{
    $inner = preg_replace('/^<svg\b[^>]*>|<\/svg>$/i', '', $svg) ?? '';

    return $inner;
}

/**
 * @param array<string, mixed> $style
 */
function qrs_draw_png(chillerlan\QRCode\Data\QRMatrix $matrix, array $style, int $scale, string $logo): string
{
    $modules = $matrix->size();
    $pixels = $modules * $scale;
    $image = imagecreatetruecolor($pixels, $pixels);
    if ($image === false) {
        return '';
    }
    imagealphablending($image, true);
    $background = qrs_allocate($image, (string) $style['background']);
    $module = qrs_allocate($image, (string) $style['module']);
    $eye = qrs_allocate($image, (string) $style['eye']);
    imagefilledrectangle($image, 0, 0, $pixels, $pixels, $background);
    $shape = (string) ($style['shape'] ?? 'square');
    for ($y = 0; $y < $modules; $y++) {
        for ($x = 0; $x < $modules; $x++) {
            $type = $matrix->get($x, $y);
            if (!qrs_module_is_dark($type)) {
                continue;
            }
            $color = qrs_module_is_eye($type) ? $eye : $module;
            $left = $x * $scale;
            $top = $y * $scale;
            if (!qrs_module_is_eye($type) && $shape === 'dot') {
                imagefilledellipse($image, $left + (int) ($scale / 2), $top + (int) ($scale / 2), (int) ($scale * 0.84), (int) ($scale * 0.84), $color);
            } else {
                imagefilledrectangle($image, $left, $top, $left + $scale - 1, $top + $scale - 1, $color);
            }
        }
    }
    $mask = (string) ($style['logo_mask'] ?? '');
    $logoColor = (string) ($style['logo_color'] ?? $style['module'] ?? '');
    if ($logo !== '' && $mask !== '' && is_file($mask) && $logoColor !== '') {
        qrs_stamp_mask(
            $image,
            $mask,
            $logoColor,
            (int) ($style['logo_w'] ?? 9) * $scale,
            (int) ($style['logo_h'] ?? 9) * $scale
        );
    }
    ob_start();
    imagepng($image);
    $bytes = ob_get_clean();
    imagedestroy($image);

    return is_string($bytes) ? $bytes : '';
}

function qrs_stamp_mask(GdImage $qr, string $maskPath, string $hex, int $boxW, int $boxH): void
{
    $mask = imagecreatefrompng($maskPath);
    if ($mask === false) {
        return;
    }
    $width = imagesx($mask);
    $height = imagesy($mask);
    $rgb = qrs_hex_to_rgb($hex);
    $tinted = imagecreatetruecolor($width, $height);
    imagealphablending($tinted, false);
    imagesavealpha($tinted, true);
    $clear = imagecolorallocatealpha($tinted, 0, 0, 0, 127);
    imagefilledrectangle($tinted, 0, 0, $width, $height, $clear);
    for ($y = 0; $y < $height; $y++) {
        for ($x = 0; $x < $width; $x++) {
            $alpha = (imagecolorat($mask, $x, $y) >> 24) & 0x7F;
            if ($alpha > 80) {
                continue;
            }
            imagesetpixel($tinted, $x, $y, imagecolorallocatealpha($tinted, $rgb[0], $rgb[1], $rgb[2], $alpha));
        }
    }
    imagealphablending($qr, true);
    imagesavealpha($qr, true);
    imagecopyresampled(
        $qr,
        $tinted,
        (int) ((imagesx($qr) - $boxW) / 2),
        (int) ((imagesy($qr) - $boxH) / 2),
        0,
        0,
        $boxW,
        $boxH,
        $width,
        $height
    );
    imagedestroy($mask);
    imagedestroy($tinted);
}

function qrs_allocate(GdImage $image, string $hex): int
{
    $rgb = qrs_hex_to_rgb($hex);

    return imagecolorallocate($image, $rgb[0], $rgb[1], $rgb[2]);
}

function qrs_module_is_dark(int $type): bool
{
    return ($type & chillerlan\QRCode\Data\QRMatrix::M_DATA_DARK) === chillerlan\QRCode\Data\QRMatrix::M_DATA_DARK
        || ($type & 0b100000000000) === 0b100000000000;
}

function qrs_module_is_eye(int $type): bool
{
    $finder = chillerlan\QRCode\Data\QRMatrix::M_FINDER;
    $dot = chillerlan\QRCode\Data\QRMatrix::M_FINDER_DOT;

    return ($type & $finder) === $finder || ($type & $dot) === $dot;
}
