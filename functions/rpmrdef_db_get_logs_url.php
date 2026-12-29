<?php 
// functions/rpmrdef_db_get_logs_url.php
if (!defined('ABSPATH')) { exit; }

function rpmrdef_db_get_logs_url($limit = null) { 

    global $wpdb;

    $table = $wpdb->prefix . RPMRDEF_TABLE_LOGR;
    if ($limit !== null) {
        $sql = "SELECT distinct(r_uri) as r_uri, count(*) as total";
    } else {
        $sql = "SELECT *";
    }
    $sql .= " FROM {$table} 
    WHERE  ".RPMRDEF_SQL_DATA_MONTH;

    // Aplica LIMIT somente se informado 
    if ($limit !== null) {
        $sql  .= " group by r_uri ORDER BY `total` DESC";
        $limit = max(1, (int) $limit);
        $sql  .= $wpdb->prepare(" LIMIT %d", $limit);
    } else $sql .= " ORDER BY `data` DESC";
    
    return $wpdb->get_results($sql, ARRAY_A);
}
