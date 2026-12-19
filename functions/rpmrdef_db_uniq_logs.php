<?php 
// functions/rpmrdef_db_uniq_logs.php
if (!defined('ABSPATH')) { exit; }

function rpmrdef_db_uniq_logs($limit = null) {

    global $wpdb;

    $data = [];
    if((int)$limit > 0) $limit = "limit {$limit}";
    $tab_bforce = $wpdb->prefix . RPMRDEF_TABLE_BFORCE;
    $tab_reglog = $wpdb->prefix . RPMRDEF_TABLE_LOGR;

    if( (int)get_option('rpmrdef_block_wp_admin', 0))
    $data['bforce'] = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$tab_bforce} WHERE ". RPMRDEF_SQL_DATA_MONTH );
    else 
    $data['bforce'] = "ðŸš«";

    $data['reglog'] = (int) $wpdb->get_var( "SELECT count(*) FROM {$tab_reglog} WHERE ". RPMRDEF_SQL_DATA_MONTH . " ORDER BY {$tab_reglog}.`data` DESC" );
    $data['reglog_dash'] = (int) $wpdb->get_var( "SELECT SUM(t.total) AS total_geral FROM ( SELECT r_uri, COUNT(*) AS total FROM {$tab_reglog} WHERE ". RPMRDEF_SQL_DATA_MONTH . " GROUP BY r_uri ORDER BY total DESC {$limit}) AS t");
    
    $data['reglog_geral'] = (int) $wpdb->get_var( "SELECT SUM(t.total) AS total_geral FROM ( SELECT r_uri, COUNT(*) AS total FROM {$tab_reglog} WHERE ". RPMRDEF_SQL_DATA_MONTH . ") AS t");

    $data['navlog'] = (int) $wpdb->get_var( "SELECT COUNT(DISTINCT `browser`) FROM {$tab_reglog} WHERE ". RPMRDEF_SQL_DATA_MONTH );
    $data['navlog_dash'] = (int) $wpdb->get_var( "SELECT SUM(t.total) AS total_geral FROM ( SELECT DISTINCT `browser`, COUNT(*) AS total FROM {$tab_reglog} WHERE ". RPMRDEF_SQL_DATA_MONTH . " GROUP BY `browser` ORDER BY total DESC {$limit} ) AS t");

    $data['ipslog'] = (int) $wpdb->get_var( "SELECT COUNT(DISTINCT `ipv4`) FROM {$tab_reglog} WHERE ". RPMRDEF_SQL_DATA_MONTH );

    return $data;
}
