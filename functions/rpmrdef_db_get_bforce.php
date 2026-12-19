<?php 
// functions/rpmrdef_db_get_bforce.php
if (!defined('ABSPATH')) { exit; }

function rpmrdef_db_get_bforce($limit = 100, $reason = '', $date_from = '', $date_to = '') {
    global $wpdb;
    $table = $wpdb->prefix . RPMRDEF_TABLE_BFORCE;
    $where = [];
    $params = [];
    if ($reason) { $where[] = 'reason = %s'; $params[] = $reason; }
    if ($date_from) { $where[] = 'data >= %s'; $params[] = $date_from; }
    if ($date_to) { $where[] = 'data <= %s'; $params[] = $date_to; }
    $where_sql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
    $params[] = (int)$limit;
    $sql = "SELECT * FROM {$table} {$where_sql} ORDER BY `data` DESC LIMIT %d";
    return $wpdb->get_results($wpdb->prepare($sql, $params));
}
