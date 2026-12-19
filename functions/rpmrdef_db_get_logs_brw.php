<?php 
// functions/rpmrdef_db_get_logs_brw.php
if (!defined('ABSPATH')) { exit; }

function rpmrdef_db_get_logs_brw($limit = null) { 

    global $wpdb;

    $table = $wpdb->prefix . RPMRDEF_TABLE_LOGR;
    if ($limit !== null) {
        $sql = "SELECT distinct(browser) as browser, count(*) as total ";
    } else {
        $sql = "SELECT *";
    }
    $sql .= " FROM {$table} 
    WHERE " . RPMRDEF_SQL_DATA_MONTH;

    // Aplica LIMIT somente se informado
    if ($limit !== null) {
        $sql  .= " group by browser ORDER BY `total` DESC";
        $limit = max(1, (int) $limit);
        $sql  .= $wpdb->prepare(" LIMIT %d", $limit);
    }
    
    return $wpdb->get_results($sql, ARRAY_A);
}
