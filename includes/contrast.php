<?php

declare(strict_types=1);

if (!defined('YOURLS_ABSPATH') && !defined('QRS_TESTING')) {
    http_response_code(403);
    exit;
}

function qrs_contrast_ratio(string $foreground, string $background): float
{
    $lighter = max(qrs_relative_luminance($foreground), qrs_relative_luminance($background));
    $darker = min(qrs_relative_luminance($foreground), qrs_relative_luminance($background));

    return ($lighter + 0.05) / ($darker + 0.05);
}

function qrs_relative_luminance(string $hex): float
{
    $rgb = qrs_hex_to_rgb($hex);
    $channels = [];
    foreach ($rgb as $channel) {
        $s = $channel / 255;
        $channels[] = $s <= 0.04045 ? $s / 12.92 : (($s + 0.055) / 1.055) ** 2.4;
    }

    return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
}

/**
 * @return array{0: int, 1: int, 2: int}
 */
function qrs_hex_to_rgb(string $hex): array
{
    $hex = ltrim(trim($hex), '#');
    if (strlen($hex) === 3) {
        $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
    }
    if (!preg_match('/^[0-9a-fA-F]{6}$/', $hex)) {
        return [0, 0, 0];
    }

    return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
}

function qrs_normalize_hex(string $value): ?string
{
    $value = strtolower(trim($value));
    if (preg_match('/^#([0-9a-f]{3})$/', $value, $short)) {
        $chars = $short[1];

        return '#' . $chars[0] . $chars[0] . $chars[1] . $chars[1] . $chars[2] . $chars[2];
    }
    if (preg_match('/^#([0-9a-f]{6})$/', $value, $full)) {
        return '#' . $full[1];
    }

    return null;
}

/**
 * @return array{module: float, eye: float, pass: bool, logo?: float}
 */
function qrs_style_contrast(string $module, string $background, string $eye, ?string $logo = null): array
{
    $moduleRatio = qrs_contrast_ratio($module, $background);
    $eyeRatio = qrs_contrast_ratio($eye, $background);
    $pass = $moduleRatio + 0.001 >= 7 && $eyeRatio + 0.001 >= 7;
    $result = [
        'module' => round($moduleRatio, 2),
        'eye' => round($eyeRatio, 2),
    ];
    if ($logo !== null && $logo !== '') {
        $logoRatio = qrs_contrast_ratio($logo, $background);
        $result['logo'] = round($logoRatio, 2);
        $pass = $pass && $logoRatio + 0.001 >= 7;
    }
    $result['pass'] = $pass;

    return $result;
}
