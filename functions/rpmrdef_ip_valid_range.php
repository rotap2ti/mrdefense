<?php
// functions/rpmrdef_ip_valid_range.php
if (!defined('ABSPATH')) { exit; }

/** Check an address against an ordered IPv4 or IPv6 range. */
function rpmrdef_ip_valid_range($ip, $range_str) {
    $ip = trim((string) $ip);
    $range_str = preg_replace('/\s+/', '', trim((string) $range_str));
    $parts = explode('-', $range_str, 2);

    if (count($parts) !== 2 || !class_exists('Longman\\IPTools\\Ip')) {
        return false;
    }

    [$start, $end] = $parts;
    if (!\Longman\IPTools\Ip::isValid($ip)
        || !\Longman\IPTools\Ip::isValid($start)
        || !\Longman\IPTools\Ip::isValid($end)) {
        return false;
    }

    $ip_bytes = @inet_pton($ip);
    $start_bytes = @inet_pton($start);
    $end_bytes = @inet_pton($end);
    if ($ip_bytes === false || $start_bytes === false || $end_bytes === false
        || strlen($ip_bytes) !== strlen($start_bytes)
        || strlen($start_bytes) !== strlen($end_bytes)
        || strcmp($start_bytes, $end_bytes) > 0) {
        return false;
    }

    return \Longman\IPTools\Ip::match($ip, $range_str) === true;
}
