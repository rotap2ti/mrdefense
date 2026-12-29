<?php 
// functions/rpmrdef_is_vpn_or_proxy.php
if (!defined('ABSPATH')) { exit; }

function rpmrdef_is_vpn_or_proxy(string $ip): bool {
    if (
        !filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        )
    ) {
        return false;
    }
    
    $proxy_headers = [
        'HTTP_VIA',
        'HTTP_X_FORWARDED_FOR',
        'HTTP_X_FORWARDED',
        'HTTP_FORWARDED',
        'HTTP_FORWARDED_FOR',
        'HTTP_CLIENT_IP',
        'HTTP_PROXY_CONNECTION'
    ];

    foreach ($proxy_headers as $header) {
        if (!empty($_SERVER[$header])) {
            return true;
        }
    }
    
    /*
    $suspicious_ports = [8080, 3128, 1080, 1194];
    foreach ($suspicious_ports as $port) {
        $conn = @fsockopen($ip, $port, $errno, $errstr, 0.5);
        if ($conn) {
            fclose($conn);
            return true;
        }
    }
    */

    $api_key = '370583-6k9c76-318056-4gp398'; //
    $endpoint = "https://proxycheck.io/v2/{$ip}?key={$api_key}&vpn=1&asn=1";

    $context = stream_context_create([
        'http' => [
            'method'  => 'GET',
            'timeout' => 4,
            'header'  => RPMRDEF_ACCESS_CURL . "\r\n"
        ]
    ]);

    $response = @file_get_contents($endpoint, false, $context);

    if ($response === false) {
        return false;
    }

    $json = json_decode($response, true);

    if (!is_array($json) || empty($json[$ip])) {
        return false;
    }

    $result = $json[$ip];

    if (
        isset($result['proxy']) &&
        $result['proxy'] === 'yes'
    ) {
        return true;
    }

    return false;
}
