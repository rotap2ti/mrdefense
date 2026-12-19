<?php 
// functions/rpmrdef_db_get_list.php
if (!defined('ABSPATH')) { exit; }

function rpmrdef_db_get_list($list = 'white') {
    global $wpdb;
    $table = $wpdb->prefix . RPMRDEF_TABLE_IPCONTROL;
    $list = ($list === 'black') ? 'black' : 'white';
    return $wpdb->get_results($wpdb->prepare("SELECT * FROM {$table} WHERE list = %s ORDER BY id DESC", $list));
}
