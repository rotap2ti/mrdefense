<?php
// functions/rpmrdef_ip_valid_cidr.php
if (!defined('ABSPATH')) { exit; }

/** Check whether an address belongs to a CIDR using Longman's IPv4/IPv6 matcher. */
function rpmrdef_ip_valid_cidr($ip, $cidr) {
    $ip = trim((string) $ip);
    $cidr = preg_replace('/\s+/', '', trim((string) $cidr));

    if (!class_exists('Longman\\IPTools\\Ip') || !\Longman\IPTools\Ip::isValid($ip)) {
        return false;
    }

    if (!preg_match('~^(.+)/([0-9]{1,3})$~', $cidr, $parts)
        || !\Longman\IPTools\Ip::isValid($parts[1])) {
        return false;
    }

    $address_bytes = @inet_pton($parts[1]);
    $prefix = (int) $parts[2];
    if ($address_bytes === false || $prefix > strlen($address_bytes) * 8) {
        return false;
    }

    return \Longman\IPTools\Ip::match($ip, $cidr) === true;
}
