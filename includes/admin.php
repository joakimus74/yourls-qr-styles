<?php

declare(strict_types=1);

if (!defined('YOURLS_ABSPATH') && !defined('QRS_TESTING')) {
    http_response_code(403);
    exit;
}

function qrs_admin_page(): void
{
    $lang = qrs_lang();
    $errors = [];
    $status = '';
    $preview = '';
    $values = [];
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        yourls_verify_nonce('qr_styles', $_REQUEST['nonce'] ?? false, false, qrs_t('problem'));
        $result = qrs_admin_handle($_POST);
        $errors = $result['errors'];
        $status = $result['status'];
        $preview = $result['preview'];
        $values = $result['values'];
    }
    echo qrs_render_admin([
        'lang' => $lang,
        'action' => yourls_admin_url('plugins.php?page=qr_styles'),
        'plugins_url' => yourls_admin_url('plugins.php'),
        'nonce' => yourls_create_nonce('qr_styles'),
        'errors' => $errors,
        'status' => $status,
        'preview' => $preview,
        'values' => $values,
        'styles' => qrs_all_styles(),
        'default' => qrs_default_id(),
        'gd' => function_exists('imagepng'),
    ]);
}

/**
 * @param array<string, mixed> $post
 * @return array{errors: list<array{field: string, message: string}>, status: string, preview: string, values: array<string, string>}
 */
function qrs_admin_handle(array $post): array
{
    $form = isset($post['qrs_form']) ? (string) $post['qrs_form'] : '';
    $values = [];
    foreach ($post as $key => $value) {
        if (is_string($key) && is_string($value) && $key !== 'nonce' && $key !== 'qrs_logo') {
            $values[$key] = $key === 'qrs_logo' ? $value : trim($value);
        }
    }
    $logo = isset($post['qrs_logo']) && is_string($post['qrs_logo']) ? $post['qrs_logo'] : '';
    if ($form === 'lang') {
        $lang = (string) ($post['qrs_lang'] ?? 'en');
        qrs_set_option('qrs_ui_lang', $lang === 'sv' ? 'sv' : 'en');

        return ['errors' => [], 'status' => '', 'preview' => '', 'values' => []];
    }
    if ($form === 'delete') {
        $id = strtolower(trim((string) ($post['name'] ?? '')));
        if (isset(qrs_locked_styles()[$id])) {
            return ['errors' => [['field' => 'qrs-styles', 'message' => 'Built-in styles cannot be deleted.']], 'status' => '', 'preview' => '', 'values' => []];
        }
        $styles = qrs_custom_styles();
        unset($styles[$id]);
        qrs_save_custom_styles($styles);
        if (qrs_default_id() === 'plain' || qrs_find_style((string) qrs_option('qrs_default', 'plain')) === null) {
            qrs_set_option('qrs_default', 'plain');
        }

        return ['errors' => [], 'status' => qrs_t('deleted'), 'preview' => '', 'values' => []];
    }
    if ($form === 'default') {
        $id = strtolower(trim((string) ($post['name'] ?? '')));
        if (!qrs_set_default_id($id)) {
            return ['errors' => [['field' => 'qrs-styles', 'message' => 'That style was not found.']], 'status' => '', 'preview' => '', 'values' => []];
        }

        return ['errors' => [], 'status' => qrs_t('default_saved'), 'preview' => '', 'values' => []];
    }
    if ($form === 'link') {
        $keyword = function_exists('yourls_sanitize_keyword') ? yourls_sanitize_keyword((string) ($post['keyword'] ?? '')) : '';
        $style = strtolower(trim((string) ($post['link_style'] ?? '')));
        if ($keyword === '' || !function_exists('yourls_get_keyword_longurl') || yourls_get_keyword_longurl($keyword) === false) {
            return ['errors' => [['field' => 'qrs-keyword', 'message' => 'That short keyword was not found.']], 'status' => '', 'preview' => '', 'values' => $values];
        }
        if (!qrs_set_link_style($keyword, $style)) {
            return ['errors' => [['field' => 'qrs-link-style', 'message' => 'Choose a style from the list.']], 'status' => '', 'preview' => '', 'values' => $values];
        }
        $chosen = $style === '' ? qrs_default_id() : $style;
        $image = qrs_render_named($chosen, yourls_link($keyword), 'svg', 6, $keyword);

        return ['errors' => [], 'status' => qrs_t('link_saved'), 'preview' => $image['body'] ?? '', 'values' => []];
    }
    if ($form === 'logo') {
        $id = strtolower(trim((string) ($post['name'] ?? '')));
        if (!isset(qrs_locked_styles()[$id])) {
            return ['errors' => [['field' => 'qrs-logo', 'message' => 'Choose a built-in style.']], 'status' => '', 'preview' => '', 'values' => []];
        }
        $safe = qrs_sanitize_svg($logo);
        if ($safe === '') {
            return ['errors' => [['field' => 'qrs-logo', 'message' => 'The logo SVG was empty or not safe to keep.']], 'status' => '', 'preview' => '', 'values' => []];
        }
        $builtin = qrs_locked_styles()[$id];
        $paintError = qrs_logo_paint_failure($safe, (string) $builtin['background']);
        if ($paintError !== null) {
            return ['errors' => [['field' => 'qrs-logo', 'message' => $paintError]], 'status' => '', 'preview' => '', 'values' => []];
        }
        $logos = qrs_logo_overrides();
        $logos[$id] = $safe;
        qrs_set_option('qrs_logos', $logos);

        return ['errors' => [], 'status' => qrs_t('saved'), 'preview' => '', 'values' => []];
    }
    if ($form === 'save' || $form === 'preview') {
        $checked = qrs_validate_style([
            'id' => (string) ($post['name'] ?? ''),
            'label' => (string) ($post['label'] ?? ''),
            'description' => (string) ($post['description'] ?? ''),
            'module' => (string) ($post['module'] ?? ''),
            'background' => (string) ($post['background'] ?? ''),
            'eye' => (string) ($post['eye'] ?? ''),
            'shape' => (string) ($post['shape'] ?? 'square'),
            'margin' => (string) ($post['margin'] ?? '4'),
            'logo' => $logo,
        ]);
        $preview = '';
        if (qrs_normalize_hex((string) ($post['module'] ?? '')) !== null && qrs_normalize_hex((string) ($post['background'] ?? '')) !== null) {
            $draft = $checked['style'];
            $image = qrs_render_qr($draft, 'https://example.com/qr-preview', 'svg', 6, (string) $draft['id']);
            $preview = $image['body'] ?? '';
        }
        if (!$checked['ok']) {
            return ['errors' => $checked['errors'], 'status' => '', 'preview' => $preview, 'values' => $values];
        }
        if ($form === 'preview') {
            return ['errors' => [], 'status' => qrs_t('previewing'), 'preview' => $preview, 'values' => $values];
        }
        $styles = qrs_custom_styles();
        $styles[$checked['style']['id']] = $checked['style'];
        qrs_save_custom_styles($styles);

        return ['errors' => [], 'status' => qrs_t('saved'), 'preview' => $preview, 'values' => []];
    }

    return ['errors' => [['field' => 'qrs-title', 'message' => 'The form was not recognised.']], 'status' => '', 'preview' => '', 'values' => []];
}

/**
 * @param array<string, mixed> $model
 */
function qrs_render_admin(array $model): string
{
    qrs_use_lang((string) ($model['lang'] ?? 'en'));
    $h = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $lang = (string) ($model['lang'] ?? 'en');
    $errors = is_array($model['errors'] ?? null) ? $model['errors'] : [];
    $errorFields = [];
    foreach ($errors as $error) {
        if (is_array($error) && isset($error['field'])) {
            $errorFields[(string) $error['field']] = (string) $error['message'];
        }
    }
    $invalid = static function (string $id) use ($errorFields): string {
        return isset($errorFields[$id]) ? ' aria-invalid="true" aria-describedby="' . $id . '-error"' : '';
    };
    $fieldError = static function (string $id) use ($errorFields, $h): string {
        return isset($errorFields[$id]) ? '<p class="qrs-error" id="' . $id . '-error">Error: ' . $h($errorFields[$id]) . '</p>' : '';
    };
    $values = is_array($model['values'] ?? null) ? $model['values'] : [];
    $val = static fn (string $key, string $fallback = ''): string => $h((string) ($values[$key] ?? $fallback));
    $nonce = (string) ($model['nonce'] ?? '');
    $action = (string) ($model['action'] ?? '');
    $alert = '';
    if ($errors !== []) {
        $items = '';
        foreach ($errors as $error) {
            if (!is_array($error)) {
                continue;
            }
            $items .= '<li><a href="#' . $h((string) $error['field']) . '">' . $h((string) $error['message']) . '</a></li>';
        }
        $alert = '<div class="qrs-alert" id="qrs-errors" role="alert" tabindex="-1"><h3>' . $h(qrs_t('problem')) . '</h3><ul>' . $items . '</ul></div>';
    }
    $status = (string) ($model['status'] ?? '');
    $statusHtml = $status !== '' ? '<div class="qrs-status" role="status">' . $h($status) . '</div>' : '';
    $rows = '';
    foreach ((array) ($model['styles'] ?? []) as $style) {
        if (!is_array($style)) {
            continue;
        }
        $id = (string) $style['id'];
        $contrast = is_array($style['contrast'] ?? null) ? $style['contrast'] : ['module' => 0, 'eye' => 0, 'pass' => false];
        $rows .= '<tr><th scope="row">' . $h((string) $style['label']) . '</th><td><code>' . $h($id) . '</code></td><td>'
            . $h((string) $style['module']) . ' / ' . $h((string) $style['background']) . '</td><td>'
            . $h((string) $contrast['module']) . ':1, ' . $h(qrs_t('eyes')) . ' ' . $h((string) $contrast['eye']) . ':1'
            . (isset($contrast['logo']) ? ', ' . $h(qrs_t('logo_contrast')) . ' ' . $h((string) $contrast['logo']) . ':1' : '')
            . (!empty($contrast['pass']) ? '' : ' — ' . $h(qrs_t('refused'))) . '</td><td>'
            . $h(!empty($style['builtin']) ? qrs_t('builtin') : qrs_t('custom'))
            . ($id === ($model['default'] ?? '') ? '. ' . $h(qrs_t('default')) : '')
            . '</td><td>' . qrs_mini_form($model, 'default', $id, sprintf(qrs_t('make_default_named'), (string) $style['label']))
            . (!empty($style['builtin']) ? '' : qrs_mini_form($model, 'delete', $id, qrs_t('delete') . ' ' . (string) $style['label']))
            . '</td></tr>';
    }
    $preview = (string) ($model['preview'] ?? '');
    $previewHtml = $preview !== '' ? '<div class="qrs-preview"><h3>Preview</h3>' . $preview . '</div>' : '';
    $options = '<option value="">' . $h(qrs_t('clear')) . '</option>';
    foreach ((array) ($model['styles'] ?? []) as $style) {
        if (is_array($style)) {
            $options .= '<option value="' . $h((string) $style['id']) . '">' . $h((string) $style['label']) . '</option>';
        }
    }
    $pngNote = empty($model['gd']) ? '<p>PNG needs the GD extension. SVG is available.</p>' : '';

    return '<section class="qrs" lang="' . $h($lang) . '" aria-labelledby="qrs-title"><style>' . qrs_admin_css() . '</style>'
        . '<h2 id="qrs-title">' . $h(qrs_t('title')) . '</h2>'
        . '<p>' . $h(qrs_t('intro')) . '</p>'
        . '<p><a href="' . $h((string) ($model['plugins_url'] ?? '#')) . '">' . $h(qrs_t('back')) . '</a></p>'
        . qrs_form_open($action, $nonce, 'lang')
        . '<fieldset><legend>' . $h(qrs_t('language')) . '</legend>'
        . '<label class="qrs-choice" for="qrs-lang-en"><input id="qrs-lang-en" type="radio" name="qrs_lang" value="en"' . ($lang === 'en' ? ' checked' : '') . '><span>' . $h(qrs_t('english')) . '</span></label>'
        . '<label class="qrs-choice" for="qrs-lang-sv"><input id="qrs-lang-sv" type="radio" name="qrs_lang" value="sv"' . ($lang === 'sv' ? ' checked' : '') . '><span>' . $h(qrs_t('swedish')) . '</span></label>'
        . '<button type="submit">' . $h(qrs_t('save')) . '</button></fieldset></form>'
        . '<nav aria-label="' . $h(qrs_t('on_this_page')) . '"><ul><li><a href="#qrs-styles">' . $h(qrs_t('styles')) . '</a></li><li><a href="#qrs-editor">' . $h(qrs_t('new')) . '</a></li><li><a href="#qrs-links">' . $h(qrs_t('links')) . '</a></li></ul></nav>'
        . $alert . $statusHtml
        . '<section aria-labelledby="qrs-styles"><h3 id="qrs-styles">' . $h(qrs_t('styles')) . '</h3>'
        . '<p>' . $h(qrs_t('contrast_note')) . '</p>'
        . '<div class="qrs-scroll" tabindex="0" role="region" aria-label="' . $h(qrs_t('styles')) . '"><table><caption>' . $h(qrs_t('styles')) . '</caption><thead><tr>'
        . '<th scope="col">' . $h(qrs_t('label')) . '</th><th scope="col">' . $h(qrs_t('name')) . '</th><th scope="col">' . $h(qrs_t('modules')) . '</th><th scope="col">' . $h(qrs_t('contrast')) . '</th><th scope="col">' . $h(qrs_t('builtin')) . '</th><th scope="col">' . $h(qrs_t('edit')) . '</th>'
        . '</tr></thead><tbody>' . $rows . '</tbody></table></div></section>'
        . '<section aria-labelledby="qrs-editor"><h3 id="qrs-editor">' . $h(qrs_t('new')) . '</h3>'
        . qrs_form_open($action, $nonce, 'save')
        . qrs_field('qrs-name', 'name', qrs_t('name'), 'text', $val('name'), $invalid('qrs-name'), true) . $fieldError('qrs-name')
        . qrs_field('qrs-label', 'label', qrs_t('label'), 'text', $val('label'), $invalid('qrs-label'), true) . $fieldError('qrs-label')
        . qrs_field('qrs-description', 'description', qrs_t('description'), 'text', $val('description'), '', false)
        . qrs_field('qrs-module', 'module', qrs_t('modules'), 'text', $val('module', '#000000'), $invalid('qrs-module') . ' autocomplete="off"', true) . $fieldError('qrs-module')
        . qrs_field('qrs-background', 'background', qrs_t('background'), 'text', $val('background', '#ffffff'), $invalid('qrs-background') . ' autocomplete="off"', true) . $fieldError('qrs-background')
        . '<p><label for="qrs-eye">' . $h(qrs_t('eyes')) . '</label></p><p id="qrs-eye-hint">' . $h(qrs_t('eye_hint')) . '</p>'
        . '<input id="qrs-eye" name="eye" type="text" value="' . $val('eye') . '" aria-describedby="qrs-eye-hint" autocomplete="off">'
        . '<fieldset><legend>' . $h(qrs_t('shape')) . '</legend><p id="qrs-shape-hint">' . $h(qrs_t('shape_hint')) . '</p>'
        . qrs_radio('qrs-shape-square', 'shape', 'square', qrs_t('square'), ($values['shape'] ?? 'square') === 'square')
        . qrs_radio('qrs-shape-rounded', 'shape', 'rounded', qrs_t('rounded'), ($values['shape'] ?? '') === 'rounded')
        . qrs_radio('qrs-shape-dot', 'shape', 'dot', qrs_t('dot'), ($values['shape'] ?? '') === 'dot')
        . '</fieldset>'
        . qrs_field('qrs-margin', 'margin', qrs_t('margin'), 'text', $val('margin', '4'), $invalid('qrs-margin'), true) . $fieldError('qrs-margin')
        . '<p><label for="qrs-logo">' . $h(qrs_t('logo')) . '</label></p><p id="qrs-logo-hint">' . $h(qrs_t('logo_hint')) . '</p>'
        . '<textarea id="qrs-logo" name="qrs_logo" rows="4" aria-describedby="qrs-logo-hint"></textarea>' . $fieldError('qrs-logo')
        . '<button type="submit" name="qrs_form" value="save">' . $h(qrs_t('save')) . '</button>'
        . '<button type="submit" name="qrs_form" value="preview">' . $h(qrs_t('preview')) . '</button></form>'
        . $previewHtml . '</section>'
        . '<section aria-labelledby="qrs-builtin-logo"><h3 id="qrs-builtin-logo">' . $h(qrs_t('logo')) . '</h3>'
        . qrs_form_open($action, $nonce, 'logo')
        . '<p><label for="qrs-logo-style">' . $h(qrs_t('styles')) . '</label></p><select id="qrs-logo-style" name="name">' . qrs_builtin_options() . '</select>'
        . '<p><label for="qrs-builtin-svg">' . $h(qrs_t('logo')) . '</label></p><textarea id="qrs-builtin-svg" name="qrs_logo" rows="4"></textarea>'
        . '<button type="submit">' . $h(qrs_t('save')) . '</button></form></section>'
        . '<section aria-labelledby="qrs-links"><h3 id="qrs-links">' . $h(qrs_t('links')) . '</h3>'
        . qrs_form_open($action, $nonce, 'link')
        . '<p><label for="qrs-keyword">' . $h(qrs_t('keyword')) . '</label></p><p id="qrs-keyword-hint">' . $h(qrs_t('keyword_hint')) . '</p>'
        . '<input id="qrs-keyword" name="keyword" type="text" required aria-describedby="qrs-keyword-hint"' . $invalid('qrs-keyword') . ' value="' . $val('keyword') . '">'
        . $fieldError('qrs-keyword')
        . '<p><label for="qrs-link-style">' . $h(qrs_t('styles')) . '</label></p><select id="qrs-link-style" name="link_style">' . $options . '</select>'
        . '<button type="submit">' . $h(qrs_t('apply')) . '</button></form>'
        . $pngNote
        . '<p><a href="' . $h(qrs_download_href($action, $nonce, 'svg', (string) ($model['default'] ?? 'plain'))) . '">' . $h(qrs_t('download_svg')) . '</a>'
        . (empty($model['gd']) ? '' : ' <a href="' . $h(qrs_download_href($action, $nonce, 'png', (string) ($model['default'] ?? 'plain'))) . '">' . $h(qrs_t('download_png')) . '</a>')
        . '</p></section>'
        . ($errors !== [] ? '<script>var el=document.getElementById("qrs-errors");if(el){el.focus();}</script>' : '')
        . '</section>';
}

/**
 * @param array<string, mixed> $model
 */
function qrs_mini_form(array $model, string $form, string $id, string $label): string
{
    $h = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    return qrs_form_open((string) $model['action'], (string) $model['nonce'], $form)
        . '<input type="hidden" name="name" value="' . $h($id) . '"><button type="submit">' . $h($label) . '</button></form>';
}

function qrs_form_open(string $action, string $nonce, string $form): string
{
    $h = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    return '<form method="post" action="' . $h($action) . '"><input type="hidden" name="nonce" value="' . $h($nonce) . '">'
        . '<input type="hidden" name="qrs_form" value="' . $h($form) . '">';
}

function qrs_field(string $id, string $name, string $label, string $type, string $value, string $extra, bool $required): string
{
    $h = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    return '<p><label for="' . $h($id) . '">' . $h($label) . '</label></p><input id="' . $h($id) . '" name="' . $h($name) . '" type="' . $h($type) . '" value="' . $value . '"'
        . ($required ? ' required' : '') . ' ' . $extra . '>';
}

function qrs_radio(string $id, string $name, string $value, string $label, bool $checked): string
{
    $h = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    return '<label class="qrs-choice" for="' . $h($id) . '"><input id="' . $h($id) . '" name="' . $h($name) . '" type="radio" value="' . $h($value) . '"'
        . ($checked ? ' checked' : '') . '><span>' . $h($label) . '</span></label>';
}

function qrs_builtin_options(): string
{
    $h = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $options = '';
    foreach (qrs_locked_styles() as $style) {
        $options .= '<option value="' . $h((string) $style['id']) . '">' . $h((string) $style['label']) . '</option>';
    }

    return $options;
}

function qrs_download_href(string $action, string $nonce, string $format, string $style): string
{
    return $action . (str_contains($action, '?') ? '&' : '?') . http_build_query([
        'qrs_download' => $format,
        'style' => $style,
        'nonce' => $nonce,
    ]);
}

/**
 * @return array{body: string, mime: string, filename: string}|array{error: string}
 */
function qrs_render_named(string $id, string $payload, string $format, int $scale, string $filename): array
{
    $style = qrs_find_style($id);
    if ($style === null) {
        return ['error' => 'That QR style was not found.'];
    }

    return qrs_render_qr($style, $payload, $format, $scale, $filename);
}

function qrs_admin_css(): string
{
    return <<<'CSS'
.qrs{color:#1a1a1a;background:#ffffff;font-size:1.125rem;line-height:1.5;max-width:72rem}
.qrs *{box-sizing:border-box}
.qrs h2,.qrs h3{color:#1a1a1a;line-height:1.3}
.qrs h2{font-size:2rem}
.qrs a:any-link{color:#073572}
.qrs :focus{outline:none}
.qrs :focus-visible{outline:3px solid #0a2f66;outline-offset:3px}
.qrs input,.qrs button,.qrs select,.qrs textarea{font:inherit;color:#1a1a1a;background:#ffffff}
.qrs input[type="text"],.qrs select,.qrs textarea{display:block;width:min(100%,40rem);min-height:44px;border:2px solid #1a1a1a;border-radius:4px;padding:0.4rem 0.6rem;margin:0.25rem 0 0.75rem}
.qrs button{min-height:44px;min-width:44px;margin:0.4rem 0.4rem 0.4rem 0;padding:0.5rem 1rem;border:3px solid #0a2f66;border-radius:4px;background:#0a2f66;color:#ffffff;cursor:pointer}
.qrs .qrs-choice{display:flex;gap:0.75rem;align-items:flex-start;min-height:44px;padding:0.4rem 0}
.qrs input[type="radio"]{width:1.5rem;height:1.5rem;accent-color:#0a2f66}
.qrs section{background:#f3f1ea;border:2px solid #1a1a1a;padding:0.25rem 1rem 1rem;margin:1rem 0}
.qrs table{border-collapse:collapse;width:100%;background:#ffffff}
.qrs caption{text-align:left;font-weight:700}
.qrs th,.qrs td{border:2px solid #1a1a1a;padding:0.5rem;text-align:left;vertical-align:top}
.qrs .qrs-alert{background:#fdecee;color:#6f1222;border:3px solid #6f1222;padding:0.75rem 1rem}
.qrs .qrs-alert h3,.qrs .qrs-alert a,.qrs .qrs-error{color:#6f1222}
.qrs .qrs-status{background:#e7f4ea;color:#0e2a16;border:3px solid #0e2a16;padding:0.75rem 1rem}
.qrs .qrs-preview svg{width:min(100%,280px);height:auto;background:#ffffff}
.qrs .qrs-scroll{overflow-x:auto}
@media (forced-colors: active){.qrs :focus-visible{outline:3px solid CanvasText}}
CSS;
}
