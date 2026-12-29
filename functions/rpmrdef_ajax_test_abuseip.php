<?php 
// functions/rpmrdef_ajax_test_abuseip.php
if (!defined('ABSPATH')) { exit; }

function rpmrdef_ajax_test_abuseip() {

    if ( ! current_user_can('manage_options') ) {
        wp_send_json_error();
    }
        $bypass = isset($_POST['token'])
        ? sanitize_text_field($_POST['token'])
        : null;
    $key = str_replace(' ', '', $bypass);

    // Endpoint da API de check
    $url = "https://api.abuseipdb.com/api/v2/check?" .
    http_build_query([
        'ipAddress'    => '8.8.8.8',
        'maxAgeInDays' => 90,
    ]);

    // Inicializa cURL
    $ch = curl_init();

    // Configurações do cURL
    curl_setopt_array($ch, [
        CURLOPT_URL            => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => [
            "Key: $key",
            "Accept: application/json"
        ],
    ]);

    // Executa a requisição
    $response = curl_exec($ch);

    // Captura o código HTTP da resposta
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE); 

    if ($httpCode !== 200) {
        // Tratamento de erro
        wp_send_json_error([
            'message' => "Erro ao consultar API,\n\nHTTP Code: $httpCode\nResposta: $response\n"
        ]);
        curl_close($ch);
        exit(1);
    } else wp_send_json_success(['message' => "Teste realizado com sucesso"]);
    
    curl_close($ch);
}
