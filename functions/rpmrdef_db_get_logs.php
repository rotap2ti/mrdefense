<?php 
// functions/rpmrdef_db_get_logs.php
if (!defined('ABSPATH')) { exit; }

function rpmrdef_db_get_logs($limit = null, $get_url = null) { 

    global $wpdb;
    
switch ($get_url) {
    case "url":
        $sql_start = "SELECT DISTINCT( r_uri ) as r_uri, count(*) as qtde, data, ipv4, browser ";
        $sql_end = " GROUP by r_uri";
        break;
    case "navigator":
        $sql_start = "SELECT DISTINCT( browser ) as browser, count(*) as qtde, data, ipv4, r_uri ";
        $sql_end = " GROUP by browser";
        break;
    default:
        $sql_start = "SELECT *";
        $sql_end = "";
        break;
}


    
    
    $table = $wpdb->prefix . RPMRDEF_TABLE_LOGR;
    if ($limit !== null) {
        $sql = "SELECT ipv4, data, r_uri, browser FROM {$table} WHERE ".RPMRDEF_SQL_DATA_MONTH." ORDER BY `data` DESC";
    } else if ($get_url !== null) {
        $sql = "{$sql_start} FROM {$table} WHERE ".RPMRDEF_SQL_DATA_MONTH." {$sql_end} ORDER BY `qtde` DESC";
    } else {
        $sql = "SELECT * FROM {$table} WHERE ".RPMRDEF_SQL_DATA_MONTH." ORDER BY `data` DESC";
    }

    // Aplica LIMIT somente se informado
    if ($limit !== null) {
        $limit = max(1, (int) $limit);
        $sql  .= $wpdb->prepare(" LIMIT %d", $limit);
    }
    
    return $wpdb->get_results($sql, ARRAY_A);
}
