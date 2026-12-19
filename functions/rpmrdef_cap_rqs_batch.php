<?php
// functions/rpmrdef_cap_rqs_batch.php
if (!defined('ABSPATH')) { exit; }

/**
 * Logs Batch REST POSTs and unauthenticated requests targeting wp-admin.
 * This runs independently of the firewall toggle so disabled protection
 * does not disable attack visibility.
 */
function rpmrdef_cap_rqs_batch(): void
{
    $method      = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? ''));
    $request_uri = (string) ($_SERVER['REQUEST_URI'] ?? '');
    $path        = (string) (wp_parse_url($request_uri, PHP_URL_PATH) ?? '');

    $is_pretty_batch = (bool) preg_match('#/wp-json/batch/v1/?$#i', $path);
    $rest_route      = isset($_GET['rest_route']) && is_string($_GET['rest_route'])
        ? rtrim((string) wp_unslash($_GET['rest_route']), '/')
        : '';
    $is_plain_batch  = $rest_route === '/batch/v1';
    $is_batch_request = $method === 'POST' && ($is_pretty_batch || $is_plain_batch);

    $is_wp_admin_path = (bool) preg_match('#(?:^|/)wp-admin(?:/|$)#i', $path);
    $is_unauthenticated_admin_request = $is_wp_admin_path && !is_user_logged_in();

    if (!$is_batch_request && !$is_unauthenticated_admin_request) {
        return;
    }

    global $wpdb;

    $table           = $wpdb->prefix . RPMRDEF_TABLE_BATCHLOG;
    $ip              = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    $user_agent      = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
    $referer         = (string) ($_SERVER['HTTP_REFERER'] ?? '');
    $content_type    = (string) ($_SERVER['CONTENT_TYPE'] ?? '');
    $content_length  = isset($_SERVER['CONTENT_LENGTH']) ? max(0, (int) $_SERVER['CONTENT_LENGTH']) : 0;
    $max_body_size   = 1024 * 1024;

    // Bound the read itself; truncating only after file_get_contents would still
    // allow a very large attacker-controlled body to exhaust PHP memory.
    $raw_body = file_get_contents('php://input', false, null, 0, $max_body_size + 1);
    if ($raw_body === false) {
        $raw_body = '';
    }

    $was_truncated = strlen($raw_body) > $max_body_size || $content_length > $max_body_size;
    if (strlen($raw_body) > $max_body_size) {
        $raw_body = substr($raw_body, 0, $max_body_size);
    }

    $headers = [];
    foreach ($_SERVER as $key => $value) {
        if (!str_starts_with($key, 'HTTP_') && !in_array($key, ['CONTENT_TYPE', 'CONTENT_LENGTH'], true)) {
            continue;
        }

        $header_value = is_scalar($value) ? (string) $value : '';
        // if (preg_match('/AUTHORIZATION|COOKIE|TOKEN|SECRET|API.?KEY|PASSWORD|NONCE|REFERER/i', (string) $key)) { $header_value = '[REDACTED]'; }
        $headers[$key] = $header_value;
    }

    $truncate = static function (string $value, int $limit): string {
        return function_exists('mb_substr')
            ? mb_substr($value, 0, $limit, 'UTF-8')
            : substr($value, 0, $limit);
    };
    $headers_json = wp_json_encode($headers, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

    $inserted = $wpdb->insert(
        $table,
        [
            'ip'              => $truncate(sanitize_text_field($ip), 45),
            'method'          => $truncate(sanitize_text_field($method), 10),
            'uri'             => $truncate(esc_url_raw($request_uri), 500),
            'user_agent'      => $truncate(sanitize_text_field($user_agent), 500),
            'referer'         => $truncate(esc_url_raw($referer), 500),
            'content_type'    => $truncate(sanitize_text_field($content_type), 100),
            'content_length'  => $content_length,
            'request_headers' => $headers_json ?: '{}',
            // Preserve the exact request body bytes (up to the read limit above).
            'post_data'       => $raw_body,
            'body_raw'        => 1,
            'body_truncated'  => $was_truncated ? 1 : 0,
            'created_at'      => current_time('mysql', true),
        ],
        ['%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%d', '%d', '%s']
    );

    if ($inserted === false) {
        error_log('[Mr Defense] Falha ao gravar log Batch/admin POST: ' . $wpdb->last_error);
    }
}
