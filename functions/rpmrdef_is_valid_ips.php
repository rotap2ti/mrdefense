<?php
// functions/rpmrdef_is_valid_ips.php
if (!defined('ABSPATH')) { exit; }

function rpmrdef_is_valid_ips($ip) {
    $ip = preg_replace('/\s+/', '', trim((string) $ip));
    if (!class_exists('Longman\\IPTools\\Ip')) return false;
    if (\Longman\IPTools\Ip::isValid($ip)) return 'ip';

    if (strpos($ip, '/') !== false) {
        $parts = explode('/', $ip, 2);
        if (count($parts) === 2 && \Longman\IPTools\Ip::isValid($parts[0])
            && ctype_digit($parts[1])
            && (int) $parts[1] <= strlen((string) @inet_pton($parts[0])) * 8) {
            return 'cidr';
        }
        return false;
    }

    if (strpos($ip, '-') !== false) {
        $parts = explode('-', $ip, 2);
        if (count($parts) === 2 && \Longman\IPTools\Ip::isValid($parts[0])
            && \Longman\IPTools\Ip::isValid($parts[1])) {
            $start = @inet_pton($parts[0]);
            $end = @inet_pton($parts[1]);
            if ($start !== false && $end !== false && strlen($start) === strlen($end)
                && strcmp($start, $end) <= 0) return 'range';
        }
    }

    return false;
}
