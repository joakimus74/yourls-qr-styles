<?php

declare(strict_types=1);

if (!defined('YOURLS_ABSPATH') && !defined('QRS_TESTING')) {
    http_response_code(403);
    exit;
}

function qrs_api_list($return)
{
    if (is_array($return)) {
        return $return;
    }
    $styles = [];
    foreach (qrs_all_styles() as $style) {
        $styles[] = qrs_public_style($style);
    }

    return [
        'statusCode' => 200,
        'message' => 'success',
        'simple' => count($styles) . ' styles',
        'styles' => $styles,
        'default' => qrs_default_id(),
    ];
}

function qrs_api_get($return)
{
    if (is_array($return)) {
        return $return;
    }
    $style = qrs_find_style(qrs_request_id('name'));
    if ($style === null) {
        return qrs_api_error(404, 'That QR style was not found.');
    }

    return ['statusCode' => 200, 'message' => 'success', 'simple' => (string) $style['label'], 'style' => qrs_public_style($style)];
}

function qrs_api_create($return)
{
    if (is_array($return)) {
        return $return;
    }

    return qrs_api_write(false);
}

function qrs_api_update($return)
{
    if (is_array($return)) {
        return $return;
    }

    return qrs_api_write(true);
}

function qrs_api_delete($return)
{
    if (is_array($return)) {
        return $return;
    }
    $id = qrs_request_id('name');
    if (isset(qrs_builtin_styles()[$id])) {
        return qrs_api_error(403, 'Built-in styles cannot be deleted.');
    }
    $styles = qrs_custom_styles();
    if (!isset($styles[$id])) {
        return qrs_api_error(404, 'That QR style was not found.');
    }
    unset($styles[$id]);
    qrs_save_custom_styles($styles);
    if (qrs_default_id() === $id) {
        qrs_set_option('qrs_default', 'plain');
    }

    return ['statusCode' => 200, 'message' => 'success', 'simple' => 'Deleted ' . $id, 'deleted' => $id];
}

function qrs_api_default($return)
{
    if (is_array($return)) {
        return $return;
    }
    $id = qrs_request_id('name');
    if (!qrs_set_default_id($id)) {
        return qrs_api_error(404, 'That QR style was not found.');
    }

    return ['statusCode' => 200, 'message' => 'success', 'simple' => 'Default is ' . $id, 'default' => $id];
}

function qrs_api_link($return)
{
    if (is_array($return)) {
        return $return;
    }
    $keyword = function_exists('yourls_sanitize_keyword') ? yourls_sanitize_keyword(qrs_request_text('keyword', 200)) : '';
    if ($keyword === '' || !function_exists('yourls_get_keyword_longurl') || yourls_get_keyword_longurl($keyword) === false) {
        return qrs_api_error(404, 'That short keyword was not found.');
    }
    $style = strtolower(qrs_request_text('style', 40));
    if (!qrs_set_link_style($keyword, $style)) {
        return qrs_api_error(404, 'That QR style was not found.');
    }

    return [
        'statusCode' => 200,
        'message' => 'success',
        'simple' => $style === '' ? 'Cleared ' . $keyword : $keyword . ' uses ' . $style,
        'link' => ['keyword' => $keyword, 'style' => $style === '' ? qrs_default_id() : $style, 'explicit' => $style !== ''],
    ];
}

function qrs_filter_styles($styles)
{
    if (!is_array($styles)) {
        $styles = [];
    }
    foreach (qrs_all_styles() as $id => $style) {
        $styles[$id] = [
            'label' => (string) $style['label'],
            'description' => (string) ($style['description'] ?? ''),
            'source' => 'qr-styles',
        ];
    }

    return $styles;
}

function qrs_filter_render($rendered, $context)
{
    if (is_array($rendered) && isset($rendered['body'], $rendered['mime'])) {
        return $rendered;
    }
    if (!is_array($context)) {
        return $rendered;
    }
    $requested = strtolower((string) ($context['style'] ?? ''));
    $keyword = (string) ($context['keyword'] ?? '');
    if ($requested === '' || $requested === 'default') {
        $requested = qrs_link_style($keyword) ?? qrs_default_id();
    }
    $style = qrs_find_style($requested);
    if ($style === null) {
        return $rendered;
    }
    $format = (string) ($context['format'] ?? 'svg');
    $scale = (int) ($context['scale'] ?? 6);
    $image = qrs_render_qr($style, (string) ($context['payload'] ?? ''), $format, $scale, $keyword !== '' ? $keyword : $requested);
    if (isset($image['error'])) {
        return $rendered;
    }
    $image['style'] = $requested;

    return $image;
}

/**
 * @param array<string, mixed> $actions
 * @return array<string, mixed>
 */
function qrs_filter_actions($actions)
{
    if (!is_array($actions)) {
        return [];
    }
    $catalog = [
        'list-qr-styles' => ['List QR styles', 'List built-in and custom QR styles, including contrast.', false, false, true],
        'get-qr-style' => ['Get QR style', 'Read one QR style.', false, false, true],
        'create-qr-style' => ['Create QR style', 'Create a custom style. Refused when module, eye, or logo contrast is below 7:1.', true, false, false],
        'update-qr-style' => ['Update QR style', 'Replace a custom style. Built-in colours stay fixed. Contrast below 7:1 is refused.', true, true, true],
        'delete-qr-style' => ['Delete QR style', 'Delete a custom style. Built-in styles cannot be deleted.', true, true, true],
        'set-default-qr-style' => ['Set default QR style', 'Choose the style used when a link has no style of its own.', true, false, true],
        'set-link-qr-style' => ['Set link QR style', 'Choose the style for one keyword. Send an empty style to clear it.', true, false, true],
    ];
    foreach ($catalog as $name => [$title, $description, $mutating, $destructive, $idempotent]) {
        $actions[$name] = [
            'title' => $title,
            'description' => $description,
            'mutating' => $mutating,
            'destructive' => $destructive,
            'idempotent' => $idempotent,
            'confirmation' => false,
            'source' => 'qr-styles',
            'params' => qrs_action_params($name),
        ];
    }

    return $actions;
}

/**
 * @return list<array<string, mixed>>
 */
function qrs_action_params(string $name): array
{
    $nameParam = ['name' => 'name', 'type' => 'string', 'required' => true, 'description' => 'Style id.'];
    $colors = [
        ['name' => 'label', 'type' => 'string', 'required' => true, 'description' => 'Human label.'],
        ['name' => 'module', 'type' => 'string', 'required' => true, 'description' => 'Module colour, hex.'],
        ['name' => 'background', 'type' => 'string', 'required' => true, 'description' => 'Background colour, hex.'],
        ['name' => 'eye', 'type' => 'string', 'required' => false, 'description' => 'Finder eye colour. Defaults to the module colour.'],
        ['name' => 'shape', 'type' => 'string', 'required' => false, 'description' => 'square, rounded, or dot.'],
        ['name' => 'margin', 'type' => 'number', 'required' => false, 'description' => 'Quiet zone, 2 to 8.'],
        ['name' => 'logo_svg', 'type' => 'string', 'required' => false, 'description' => 'Optional centre logo as SVG. Scripts are removed.'],
    ];
    return match ($name) {
        'get-qr-style', 'delete-qr-style', 'set-default-qr-style' => [$nameParam],
        'create-qr-style' => array_merge([$nameParam], $colors),
        'update-qr-style' => array_merge([$nameParam], $colors),
        'set-link-qr-style' => [
            ['name' => 'keyword', 'type' => 'string', 'required' => true, 'description' => 'Existing keyword.'],
            ['name' => 'style', 'type' => 'string', 'required' => false, 'description' => 'Style id. Empty clears the link.'],
        ],
        default => [],
    };
}

function qrs_api_write(bool $update): array
{
    $id = qrs_request_id('name');
    if ($update && isset(qrs_builtin_styles()[$id])) {
        return qrs_api_logo_only($id);
    }
    $existing = qrs_custom_styles()[$id] ?? [];
    $logo = array_key_exists('logo_svg', $_REQUEST) ? qrs_request_text('logo_svg', 100000) : (string) ($existing['logo'] ?? '');
    $checked = qrs_validate_style([
        'id' => $id,
        'label' => qrs_request_text('label', 80),
        'description' => qrs_request_text('description', 240),
        'module' => qrs_request_text('module', 20),
        'background' => qrs_request_text('background', 20),
        'eye' => qrs_request_text('eye', 20),
        'shape' => qrs_request_text('shape', 20) !== '' ? qrs_request_text('shape', 20) : (string) ($existing['shape'] ?? 'square'),
        'margin' => qrs_request_text('margin', 2) !== '' ? qrs_request_text('margin', 2) : (string) ($existing['margin'] ?? 4),
        'logo' => $logo,
    ], false);
    if (!$checked['ok']) {
        return qrs_api_error(400, $checked['errors'][0]['message'], ['contrast' => $checked['contrast'], 'errors' => $checked['errors']]);
    }
    $styles = qrs_custom_styles();
    if (!$update && isset($styles[$id])) {
        return qrs_api_error(409, 'That style already exists. Update it instead.');
    }
    if ($update && !isset($styles[$id])) {
        return qrs_api_error(404, 'That QR style was not found.');
    }
    $styles[$id] = $checked['style'];
    qrs_save_custom_styles($styles);

    return [
        'statusCode' => 200,
        'message' => 'success',
        'simple' => ($update ? 'Updated ' : 'Created ') . $id,
        'style' => qrs_public_style(qrs_find_style($id) ?? $checked['style']),
    ];
}

function qrs_api_logo_only(string $id): array
{
    $logo = qrs_request_text('logo_svg', 100000);
    if ($logo === '') {
        return qrs_api_error(403, 'Built-in colours cannot be changed. You can replace the logo by sending logo_svg.');
    }
    $safe = qrs_sanitize_svg($logo);
    if ($safe === '') {
        return qrs_api_error(400, 'The logo SVG was empty or not safe to keep.');
    }
    $builtin = qrs_builtin_styles()[$id] ?? null;
    if (is_array($builtin)) {
        $paintError = qrs_logo_paint_failure($safe, (string) $builtin['background']);
        if ($paintError !== null) {
            return qrs_api_error(400, $paintError);
        }
    }
    $logos = qrs_logo_overrides();
    $logos[$id] = $safe;
    qrs_set_option('qrs_logos', $logos);

    return ['statusCode' => 200, 'message' => 'success', 'simple' => 'Updated logo for ' . $id, 'style' => qrs_public_style(qrs_find_style($id) ?? [])];
}

/**
 * @param array<string, mixed> $style
 * @return array<string, mixed>
 */
function qrs_public_style(array $style): array
{
    $contrast = $style['contrast'] ?? qrs_style_contrast(
        (string) ($style['module'] ?? '#000000'),
        (string) ($style['background'] ?? '#ffffff'),
        (string) ($style['eye'] ?? '#000000'),
        isset($style['logo_color']) ? (string) $style['logo_color'] : null
    );

    return [
        'name' => (string) ($style['id'] ?? ''),
        'label' => (string) ($style['label'] ?? ''),
        'description' => (string) ($style['description'] ?? ''),
        'builtin' => !empty($style['builtin']),
        'module' => (string) ($style['module'] ?? ''),
        'background' => (string) ($style['background'] ?? ''),
        'eye' => (string) ($style['eye'] ?? ''),
        'shape' => (string) ($style['shape'] ?? 'square'),
        'margin' => (int) ($style['margin'] ?? 4),
        'has_logo' => (string) ($style['logo'] ?? '') !== '',
        'contrast' => $contrast,
    ];
}

/**
 * @param array<string, mixed> $extra
 * @return array<string, mixed>
 */
function qrs_api_error(int $code, string $message, array $extra = []): array
{
    return array_merge([
        'statusCode' => $code,
        'errorCode' => (string) $code,
        'message' => $message,
        'simple' => $message,
    ], $extra);
}

function qrs_request_text(string $key, int $limit): string
{
    if (!isset($_REQUEST[$key]) || is_array($_REQUEST[$key])) {
        return '';
    }
    $value = (string) $_REQUEST[$key];
    if (strlen($value) > $limit) {
        $value = substr($value, 0, $limit);
    }

    return $key === 'logo_svg' ? $value : trim($value);
}

function qrs_request_id(string $key): string
{
    return strtolower(qrs_request_text($key, 40));
}
