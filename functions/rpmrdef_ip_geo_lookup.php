<?php
if (!defined('ABSPATH')) { exit; }

/** Look up cached IP geography first, then the configured ipgeolocation.io API. */
function rpmrdef_ip_geo_lookup(string $ip): array {
    global $wpdb;
    if (!filter_var($ip, FILTER_VALIDATE_IP)) return [];
    $table = $wpdb->prefix . 'rpmrdef_ip_geo_cache';
    $row = $wpdb->get_row($wpdb->prepare("SELECT country_code2, isp, updated_at FROM {$table} WHERE ip = %s", $ip), ARRAY_A);
    $updated = is_array($row) ? strtotime((string) $row['updated_at'] . ' UTC') : false;
    if (is_array($row) && $updated !== false && $updated > time() - 900) return $row;

    $geo = rpmrdef_get_geolocation($ip);
    if (!is_array($geo)) $geo = [];
    $country = strtoupper(sanitize_text_field((string) ($geo['country_code2'] ?? '')));
    $isp = sanitize_text_field((string) ($geo['isp'] ?? ''));
    $wpdb->replace($table, [
        'ip' => $ip,
        'country_code2' => preg_match('/^[A-Z]{2}$/', $country) ? $country : '',
        'isp' => $isp,
        'updated_at' => current_time('mysql', true),
    ], ['%s', '%s', '%s', '%s']);
    return ['country_code2' => $country, 'isp' => $isp];
}
