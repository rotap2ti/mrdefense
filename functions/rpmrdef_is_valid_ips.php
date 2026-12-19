<?php 
// functions/rpmrdef_is_valid_ips.php
if (!defined('ABSPATH')) { exit; }

function rpmrdef_is_valid_ips($ip) {
    $ip = preg_replace('/\s+/', '', trim((string) $ip));
    if (filter_var($ip, FILTER_VALIDATE_IP)) return 'ip';
    if (strpos($ip, '/') !== false) {
        $parts = explode('/', $ip, 2);
        return count($parts) === 2 && filter_var($parts[0], FILTER_VALIDATE_IP)
            && ctype_digit($parts[1])
            && (int) $parts[1] <= (strlen(inet_pton($parts[0])) * 8) ? 'cidr' : false;
    }
    if (strpos($ip, '-') !== false) {
        $parts = array_map('trim', explode('-', $ip, 2));
        if (count($parts) === 2 && filter_var($parts[0], FILTER_VALIDATE_IP) && filter_var($parts[1], FILTER_VALIDATE_IP)
            && strlen(inet_pton($parts[0])) === strlen(inet_pton($parts[1])) && strcmp(inet_pton($parts[0]), inet_pton($parts[1])) <= 0) return 'range';
    }
    return false;
}
