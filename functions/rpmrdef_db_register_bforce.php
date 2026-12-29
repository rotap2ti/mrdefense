<?php 
// functions/rpmrdef_db_register_bforce.php
if (!defined('ABSPATH')) { exit; }

function rpmrdef_db_register_bforce($username = '') {
    global $wpdb;
    $ip = rpmrdef_get_client_ip();
    if (!$ip) return false;
    $table = $wpdb->prefix . RPMRDEF_TABLE_BFORCE;
    $data = [
        'ip' => $ip,
        'url' => esc_url_raw((string) ($_SERVER['REQUEST_URI'] ?? '')),
        'log' => sanitize_text_field((string) $username),
        'pwd' => '',
        // Keep authentication handling independent from external geo APIs.
        'isp' => 'N/D',
        'pais' => 'ND',
        'data' => current_time('mysql'),
        'reason' => 'Falha de autenticação; senha não armazenada',
    ];
    return $wpdb->insert($table, $data, ['%s','%s','%s','%s','%s','%s','%s','%s']);
}
