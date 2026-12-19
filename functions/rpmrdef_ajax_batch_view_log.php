<?php
if (!defined('ABSPATH')) { exit; }

function rpmrdef_ajax_batch_view_log(): void {
    if (!current_user_can('manage_options')) {
        wp_send_json_error('Permissão negada.', 403);
    }
    check_ajax_referer('rpmrdef_batch_view_log', 'nonce');

    $id = isset($_POST['id']) ? absint($_POST['id']) : 0;
    if ($id < 1) wp_send_json_error('Identificador inválido.', 400);

    global $wpdb;
    $table = $wpdb->prefix . RPMRDEF_TABLE_BATCHLOG;
    $log = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT id, ip, method, uri, user_agent, referer, content_type, content_length, request_headers, post_data, body_raw, body_truncated, created_at FROM {$table} WHERE id = %d",
            $id
        ),
        ARRAY_A
    );
    if (!$log) wp_send_json_error('Registro não encontrado.', 404);

    $stored_body = (string) ($log['post_data'] ?? '');
    $log['captured_body_bytes'] = strlen($stored_body);
    $log['legacy_body_was_processed'] = empty($log['body_raw']);

    wp_send_json_success($log);
}
