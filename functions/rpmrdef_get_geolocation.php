<?php 
// functions/rpmrdef_get_geolocation.php
if (!defined('ABSPATH')) { exit; }

function rpmrdef_get_geolocation($ip) {
    $lang = 'pt';$fields = '*';$excludes = '';

    $url = "https://api.ipgeolocation.io/ipgeo?apiKey=" . urlencode(get_option('rpmrdef_api_geo_tkn', '')) . "&ip=" . urlencode($ip) . "&lang=$lang&fields=$fields&excludes=$excludes";
    $cURL = curl_init($url);

    curl_setopt_array($cURL, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 5,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'Accept: application/json',
            'User-Agent: ' . RPMRDEF_ACCESS_CURL
        ]
    ]);

    $response = curl_exec($cURL);
    // curl_close($cURL);
    return json_decode($response, true) ?? '{}';
}
