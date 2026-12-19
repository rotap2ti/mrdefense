<?php 
// functions/rpmrdef_db_delete_ip.php
if (!defined('ABSPATH')) { exit; }

function rpmrdef_db_delete_ip($id) {
    global $wpdb;
    $table = $wpdb->prefix . RPMRDEF_TABLE_IPCONTROL;
    return $wpdb->delete($table, ['id' => (int)$id], ['%d']);
}
