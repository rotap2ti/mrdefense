<?php 
// functions/rpmrdef_get_client_ip.php
if (!defined('ABSPATH')) { exit; }

function rpmrdef_get_client_ip() {
    $remote = trim((string) ($_SERVER['REMOTE_ADDR'] ?? ''));
    if (!filter_var($remote, FILTER_VALIDATE_IP)) return false;
    $trusted = get_option('rpmrdef_trusted_proxy_ips', []);
    if (!is_array($trusted)) $trusted = preg_split('/[\r\n,]+/', (string) $trusted);
    $trusted = array_values(array_filter(array_map('trim', $trusted), static fn($ip) => filter_var($ip, FILTER_VALIDATE_IP)));
    if (!in_array($remote, $trusted, true)) return $remote;

    $forwarded = array_map('trim', explode(',', (string) ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? '')));
    foreach (array_reverse($forwarded) as $candidate) {
        if (!filter_var($candidate, FILTER_VALIDATE_IP)) continue;
        if (in_array($candidate, $trusted, true)) continue;
        return $candidate;
    }
    return $remote;
}
