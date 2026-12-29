<?php 
// functions/rpmrdef_get_cidr.php
if (!defined('ABSPATH')) { exit; }

function rpmrdef_get_cidr($ip) {

    $url = "https://api.hackertarget.com/aslookup/?q=" . urlencode($ip) . "&output=json";

    $ch = curl_init();

    curl_setopt_array($ch, [
        CURLOPT_URL            => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_USERAGENT      => RPMRDEF_ACCESS_CURL,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ]);

    $response = curl_exec($ch);

    if ($response === false) {
        $error = curl_error($ch);
        curl_close($ch);
        throw new Exception('Erro cURL: ' . $error);
    }

    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($http_code !== 200) {

        $geoData = rpmrdef_get_geolocation($ip);

        $geo = json_decode($geoData, true);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($geo)) {
            $geo = ['country_code2' => 'Nn', 'isp' => 'N/D'];
        }
        if (($geo['country_code2'] !== 'Nn') &&  ($geo['isp'] !== 'N/D'))
            $data['asn_name'] = $geo['isp'] . ", " . $geo['country_code2']; 
        else  
            throw new Exception('Erro HTTP: ' . $http_code);
    }

    $data = json_decode($response, true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception('JSON inválido retornado pela API');
    }

    if (isset($data['asn_range'])) {
        return $data;
    }

    return false;
}
