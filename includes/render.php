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
        $matrix = qrs_matrix($payload, $margin, $ecc, $logo !== '');
    } catch (Throwable $e) {
        return ['error' => 'The QR code could not be built.'];
    }
    $body = $format === 'png'
        ? qrs_draw_png($matrix, $style, $scale, $logo)
        : qrs_draw_svg($matrix, $style, $logo, $payload);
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

function qrs_matrix(string $payload, int $margin, string $ecc, bool $logo): chillerlan\QRCode\Data\QRMatrix
{
    $levels = [
        'L' => chillerlan\QRCode\Common\EccLevel::L,
        'M' => chillerlan\QRCode\Common\EccLevel::M,
        'Q' => chillerlan\QRCode\Common\EccLevel::Q,
        'H' => chillerlan\QRCode\Common\EccLevel::H,
    ];
    $options = new chillerlan\QRCode\QROptions([
        'eccLevel' => $levels[$ecc] ?? $levels['M'],
        'addQuietzone' => true,
        'quietzoneSize' => $margin,
        'addLogoSpace' => $logo,
        'logoSpaceWidth' => $logo ? 9 : 0,
        'logoSpaceHeight' => $logo ? 9 : 0,
    ]);
    $qr = new chillerlan\QRCode\QRCode($options);

    return $qr->addByteSegment($payload)->getQRMatrix();
}

/**
 * @param array<string, mixed> $style
 */
function qrs_draw_svg(chillerlan\QRCode\Data\QRMatrix $matrix, array $style, string $logo, string $payload): string
{
    $size = $matrix->size();
    $background = (string) $style['background'];
    $parts = [];
    for ($y = 0; $y < $size; $y++) {
        for ($x = 0; $x < $size; $x++) {
            $type = $matrix->get($x, $y);
            if (!qrs_module_is_dark($type)) {
                continue;
            }
            $color = qrs_module_is_eye($type) ? (string) $style['eye'] : (string) $style['module'];
            $parts[] = qrs_module_svg($x, $y, (string) $style['shape'], $color, qrs_module_is_eye($type));
        }
    }
    $logoMarkup = '';
    if ($logo !== '') {
        $logoMarkup = qrs_logo_svg_group($logo, $size);
    }
    $title = htmlspecialchars('QR code for ' . $payload, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    return '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
        . '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $size . ' ' . $size . '" role="img">'
        . '<title>' . $title . '</title>'
        . '<rect width="' . $size . '" height="' . $size . '" fill="' . $background . '"/>'
        . implode('', $parts)
        . $logoMarkup
        . '</svg>';
}

function qrs_module_svg(int $x, int $y, string $shape, string $color, bool $eye): string
{
    if ($eye || $shape === 'square') {
        return '<rect x="' . $x . '" y="' . $y . '" width="1" height="1" fill="' . $color . '"/>';
    }
    if ($shape === 'rounded') {
        return '<rect x="' . $x . '" y="' . $y . '" width="1" height="1" rx="0.35" fill="' . $color . '"/>';
    }

    return '<circle cx="' . ($x + 0.5) . '" cy="' . ($y + 0.5) . '" r="0.42" fill="' . $color . '"/>';
}

function qrs_logo_svg_group(string $logo, int $size): string
{
    $safe = qrs_sanitize_svg($logo);
    if ($safe === '') {
        return '';
    }
    $box = (int) floor($size * 0.22);
    $box = max(7, $box);
    if ($box % 2 === 0) {
        $box++;
    }
    $start = (int) floor(($size - $box) / 2);

    return '<g transform="translate(' . $start . ' ' . $start . ')">'
        . '<svg x="0" y="0" width="' . $box . '" height="' . $box . '" viewBox="0 0 128 72">'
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
    ob_start();
    imagepng($image);
    $bytes = ob_get_clean();
    imagedestroy($image);

    return is_string($bytes) ? $bytes : '';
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
