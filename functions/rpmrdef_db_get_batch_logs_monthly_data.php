<?php
// functions/rpmrdef_db_get_batch_logs_monthly_data.php
if (!defined('ABSPATH')) { exit; }

function rpmrdef_db_get_batch_logs_monthly_data() {
    global $wpdb;
    $table = $wpdb->prefix . RPMRDEF_TABLE_BATCHLOG;

    $sql = "SELECT DATE_FORMAT(created_at, '%Y-%m') AS month, COUNT(*) AS count
            FROM {$table}
            GROUP BY DATE_FORMAT(created_at, '%Y-%m')
            ORDER BY month ASC";

    $results = $wpdb->get_results($sql, ARRAY_A);

    return $results ?: [];
}