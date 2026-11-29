<?php

declare(strict_types=1);

if (!defined('YOURLS_ABSPATH') && !defined('QRS_TESTING')) {
    http_response_code(403);
    exit;
}

function qrs_option(string $name, mixed $default = null): mixed
{
    if (!function_exists('yourls_get_option')) {
        return $default;
    }
    $value = yourls_get_option($name);

    return $value === false || $value === null ? $default : $value;
}

function qrs_set_option(string $name, mixed $value): void
{
    if (!function_exists('yourls_get_option')) {
        return;
    }
    if (yourls_get_option($name) === false) {
        yourls_add_option($name, $value);
        return;
    }
    yourls_update_option($name, $value);
}

/**
 * @return array<string, array<string, mixed>>
 */
function qrs_custom_styles(): array
{
    $stored = qrs_option('qrs_styles', []);
    if (!is_array($stored)) {
        return [];
    }
    $styles = [];
    foreach ($stored as $id => $style) {
        if (!is_string($id) || !is_array($style)) {
            continue;
        }
        $styles[$id] = $style;
    }

    return $styles;
}

/**
 * @param array<string, array<string, mixed>> $styles
 */
function qrs_save_custom_styles(array $styles): void
{
    qrs_set_option('qrs_styles', $styles);
}

/**
 * @return array<string, string>
 */
function qrs_logo_overrides(): array
{
    $stored = qrs_option('qrs_logos', []);
    if (!is_array($stored)) {
        return [];
    }
    $logos = [];
    foreach ($stored as $id => $logo) {
        if (is_string($id) && is_string($logo) && $logo !== '') {
            $logos[$id] = $logo;
        }
    }

    return $logos;
}

/**
 * @return array<string, array<string, mixed>>
 */
function qrs_all_styles(): array
{
    $styles = qrs_locked_styles();
    $overrides = qrs_logo_overrides();
    foreach ($styles as $id => $style) {
        if (isset($overrides[$id])) {
            $styles[$id]['logo'] = $overrides[$id];
        }
        $styles[$id]['contrast'] = qrs_style_contrast(
            (string) $style['module'],
            (string) $style['background'],
            (string) $style['eye'],
            isset($style['logo_color']) ? (string) $style['logo_color'] : null
        );
    }
    foreach (qrs_custom_styles() as $id => $style) {
        if (isset($styles[$id])) {
            continue;
        }
        $styles[$id] = $style;
        $styles[$id]['builtin'] = false;
        $styles[$id]['contrast'] = qrs_style_contrast(
            (string) ($style['module'] ?? '#000000'),
            (string) ($style['background'] ?? '#ffffff'),
            (string) ($style['eye'] ?? $style['module'] ?? '#000000')
        );
    }

    return $styles;
}

/**
 * @return array<string, mixed>|null
 */
function qrs_find_style(string $id): ?array
{
    $styles = qrs_all_styles();

    return $styles[$id] ?? null;
}

function qrs_default_id(): string
{
    $id = (string) qrs_option('qrs_default', 'plain');

    return qrs_find_style($id) !== null ? $id : 'plain';
}

function qrs_set_default_id(string $id): bool
{
    if (qrs_find_style($id) === null) {
        return false;
    }
    qrs_set_option('qrs_default', $id);

    return true;
}

/**
 * @return array<string, string>
 */
function qrs_link_map(): array
{
    $stored = qrs_option('qrs_links', []);
    if (!is_array($stored)) {
        return [];
    }
    $links = [];
    foreach ($stored as $keyword => $style) {
        if (is_string($keyword) && is_string($style)) {
            $links[$keyword] = $style;
        }
    }

    return $links;
}

function qrs_link_style(string $keyword): ?string
{
    $style = qrs_link_map()[$keyword] ?? '';

    return $style !== '' && qrs_find_style($style) !== null ? $style : null;
}

function qrs_set_link_style(string $keyword, string $style): bool
{
    $map = qrs_link_map();
    if ($style === '') {
        unset($map[$keyword]);
        qrs_set_option('qrs_links', $map);

        return true;
    }
    if (qrs_find_style($style) === null) {
        return false;
    }
    $map[$keyword] = $style;
    qrs_set_option('qrs_links', $map);

    return true;
}
