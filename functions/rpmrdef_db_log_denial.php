<?php 
// functions/rpmrdef_db_log_denial.php
if (!defined('ABSPATH')) { exit; }

function rpmrdef_db_log_denial($ip, $reason) {
    global $wpdb;
    $table = $wpdb->prefix . RPMRDEF_TABLE_LOGS;
    $url = isset($_SERVER['REQUEST_URI']) ? esc_url_raw($_SERVER['REQUEST_URI']) : '';
    $ua = isset($_SERVER['HTTP_USER_AGENT']) ? sanitize_text_field($_SERVER['HTTP_USER_AGENT']) : '';
    return $wpdb->insert($table, [
        'ip' => sanitize_text_field($ip),
        'data' => current_time('mysql'),
        'url' => $url,
        'user_agent' => $ua,
        'reason' => sanitize_text_field($reason),
    ], ['%s','%s','%s','%s','%s']);
}
