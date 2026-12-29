<?php
// functions/rpmrdef_db_get_batch_logs.php
if (!defined('ABSPATH')) { exit; }

function rpmrdef_db_get_batch_logs($limit = null) {
    global $wpdb;
    $table = $wpdb->prefix . RPMRDEF_TABLE_BATCHLOG;

    $sql = "SELECT id, ip, method, uri, user_agent, referer, content_type, content_length, request_headers, post_data, created_at
            FROM {$table}
            ORDER BY created_at DESC";

    if ($limit !== null) {
        $sql = $wpdb->prepare($sql . " LIMIT %d", (int) $limit);
    }

    $results = $wpdb->get_results($sql, ARRAY_A);

    return $results ?: [];
}