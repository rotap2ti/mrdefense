<?php 
// functions/mrdef_db_delete_ip.php
if (!defined('ABSPATH')) { exit; }

function mrdef_db_delete_ip($id) {
    global $wpdb;
    $table = $wpdb->prefix . MRDEF_TABLE_IPCONTROL;
    return $wpdb->delete($table, ['id' => (int)$id], ['%d']);
}
