<?php 
// functions/rpmrdef_db_increment_deny_count.php
if (!defined('ABSPATH')) { exit; }

function rpmrdef_db_increment_deny_count($ip) {
    global $wpdb;
    $table = $wpdb->prefix . RPMRDEF_TABLE_IPCONTROL;
    return $wpdb->query(
        $wpdb->prepare(
            "UPDATE {$table}
             SET cd = cd + 1
             WHERE ip = %s
               AND list = 'black'
               AND isblock = 'sim'",
            $ip
        )
    );
}
