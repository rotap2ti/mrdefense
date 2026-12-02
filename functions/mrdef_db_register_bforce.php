<?php 
// functions/mrdef_db_register_bforce.php
if (!defined('ABSPATH')) { exit; }

function mrdef_db_register_bforce($username = '') {
    global $wpdb;
    $ip = mrdef_get_client_ip();
    if (!$ip) return false;
    $geo = function_exists('mrdef_ip_geo_lookup') ? mrdef_ip_geo_lookup($ip) : [];
    $table = $wpdb->prefix . MRDEF_TABLE_BFORCE;
    $data = [
        'ip' => $ip,
        'url' => esc_url_raw((string) ($_SERVER['REQUEST_URI'] ?? '')),
        'log' => sanitize_text_field((string) $username),
        'pwd' => '',
        'isp' => sanitize_text_field((string) ($geo['isp'] ?? 'N/D')),
        'pais' => sanitize_text_field((string) ($geo['country_code2'] ?? 'ND')),
        'data' => current_time('mysql'),
        'reason' => 'Falha de autenticação; senha não armazenada',
    ];
    return $wpdb->insert($table, $data, ['%s','%s','%s','%s','%s','%s','%s','%s']);
}
