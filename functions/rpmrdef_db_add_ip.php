<?php 
// functions/rpmrdef_db_add_ip.php
if (!defined('ABSPATH')) { exit; }

function rpmrdef_db_add_ip($ip, $list = 'black', $isblock = 'sim', $range = '0') {
    global $wpdb;
    $ip = trim((string) $ip);
    $kind = rpmrdef_is_valid_ips($ip);
    if (!$kind || !in_array($list, ['black', 'white'], true)) return false;
    $range = in_array($kind, ['range', 'cidr'], true) ? '1' : '0';
    $table = $wpdb->prefix . RPMRDEF_TABLE_IPCONTROL;
    return $wpdb->insert($table, [
        'ip' => sanitize_text_field($ip),
        'isblock' => ($isblock === 'sim' ? 'sim' : 'não'),
        'range' => sanitize_text_field($range),
        'list' => ($list === 'black' ? 'black' : 'white'),
    ], ['%s','%s','%s','%s']);
}

/*
function rpmrdef_db_add_ip($ip, $list = 'black', $isblock = 'sim', $range = '0') {
    global $wpdb;
    $table = $wpdb->prefix . RPMRDEF_TABLE_IPCONTROL;
    return $wpdb->insert($table, [
        'ip' => sanitize_text_field($ip),
        'isblock' => ($isblock === 'sim' ? 'sim' : 'não'),
        'range' => sanitize_text_field($range),
        'list' => ($list === 'black' ? 'black' : 'white'),
    ], ['%s','%s','%s','%s']);
}

*/
