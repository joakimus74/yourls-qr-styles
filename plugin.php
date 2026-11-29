<?php
/*
Plugin Name: QR Styles
Plugin URI: https://yourls.org/
Description: High-contrast QR styles for YOURLS. Works on its own and with AI Connector. Plain, JUS, and Helsingborg are built in. Styles below 7:1 contrast are refused. The Helsingborg shield is an optional pack.
Version: 1.1.0
Author: YOURLS AI Connector contributors
Author URI: https://yourls.org/
License: MIT
*/

if (!defined('YOURLS_ABSPATH')) {
    http_response_code(403);
    exit;
}

define('QRS_VERSION', '1.1.0');
define('QRS_PLUGIN_DIR', __DIR__);

require_once __DIR__ . '/includes/contrast.php';
require_once __DIR__ . '/includes/sanitize.php';
require_once __DIR__ . '/includes/styles.php';
require_once __DIR__ . '/includes/render.php';
require_once __DIR__ . '/includes/store.php';
require_once __DIR__ . '/includes/i18n.php';
require_once __DIR__ . '/includes/api.php';
require_once __DIR__ . '/includes/admin.php';

$qrsVendor = __DIR__ . '/vendor/autoload.php';
if (is_file($qrsVendor)) {
    require_once $qrsVendor;
}

foreach ([
    'list-qr-styles' => 'qrs_api_list',
    'get-qr-style' => 'qrs_api_get',
    'create-qr-style' => 'qrs_api_create',
    'update-qr-style' => 'qrs_api_update',
    'delete-qr-style' => 'qrs_api_delete',
    'set-default-qr-style' => 'qrs_api_default',
    'set-link-qr-style' => 'qrs_api_link',
] as $qrsAction => $qrsCallback) {
    yourls_add_filter('api_action_' . $qrsAction, $qrsCallback);
}

yourls_add_filter('ai_connector_qr_styles', 'qrs_filter_styles');
yourls_add_filter('ai_connector_qr_render', 'qrs_filter_render', 10, 2);
yourls_add_filter('ai_connector_actions', 'qrs_filter_actions');
yourls_add_action('plugins_loaded', 'qrs_register_admin_page');
yourls_add_action('plugins_loaded', 'qrs_maybe_download');

function qrs_register_admin_page(): void
{
    yourls_register_plugin_page('qr_styles', 'QR styles', 'qrs_admin_page');
}

function qrs_maybe_download(): void
{
    $format = isset($_GET['qrs_download']) ? (string) $_GET['qrs_download'] : '';
    if ($format === '' || (($_GET['page'] ?? '') !== 'qr_styles')) {
        return;
    }
    if (!function_exists('yourls_is_valid_user') || !yourls_is_valid_user()) {
        return;
    }
    yourls_verify_nonce('qr_styles', $_GET['nonce'] ?? false);
    $styleId = strtolower((string) ($_GET['style'] ?? qrs_default_id()));
    $keyword = function_exists('yourls_sanitize_keyword') ? yourls_sanitize_keyword((string) ($_GET['keyword'] ?? '')) : '';
    if ($keyword !== '' && function_exists('yourls_get_keyword_longurl') && yourls_get_keyword_longurl($keyword) !== false) {
        $payload = yourls_link($keyword);
        $filename = $keyword;
        $assigned = qrs_link_style($keyword);
        if (!isset($_GET['style']) && $assigned !== null) {
            $styleId = $assigned;
        }
    } else {
        $payload = 'https://example.com/qr-preview';
        $filename = $styleId;
    }
    $image = qrs_render_named($styleId, $payload, $format === 'png' ? 'png' : 'svg', 8, $filename);
    if (isset($image['error'])) {
        yourls_die(htmlspecialchars((string) $image['error'], ENT_QUOTES, 'UTF-8'), 'QR styles', 400);
    }
    header('Content-Type: ' . $image['mime']);
    header('Content-Disposition: attachment; filename="' . $image['filename'] . '"');
    header('X-Content-Type-Options: nosniff');
    echo $image['body'];
    exit;
}
