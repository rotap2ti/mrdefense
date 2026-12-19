<?php 
// functions/rpmrdef_ajax_test_ipgeo.php
if (!defined('ABSPATH')) { exit; }

function rpmrdef_ajax_test_ipgeo() {

    if (!current_user_can('manage_options')) {
        wp_send_json_error([
            'message' => 'Permissão negada'
        ]);
    }

    $ip = '8.8.8.8';

    $token = isset($_POST['token'])
        ? sanitize_text_field($_POST['token'])
        : '';

    if (empty($token)) {
        wp_send_json_error([
            'message' => 'Token não informado'
        ]);
    }

    $lang     = 'pt';
    $fields   = '*';
    $excludes = '';

    $url = "https://api.ipgeolocation.io/ipgeo?apiKey=" .
           rawurlencode($token) .
           "&ip={$ip}&lang={$lang}&fields={$fields}&excludes={$excludes}";

    $ch = curl_init($url);

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 5,
        CURLOPT_HTTPHEADER     => [
            'Accept: application/json',
            'User-Agent: ' . RPMRDEF_ACCESS_CURL
        ]
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode !== 200 || empty($response)) {
        wp_send_json_error([
            'message'  => 'Erro ao consultar API',
            'response' => $response
        ]);
    }

    $json = json_decode($response, true);

    if (json_last_error() !== JSON_ERROR_NONE) {
        wp_send_json_error([
            'message' => 'Resposta inválida da API'
        ]);
    }

    // API respondeu corretamente
    wp_send_json_success($json);
}
