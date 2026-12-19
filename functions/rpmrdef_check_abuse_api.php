<?php 
// functions/rpmrdef_check_abuse_api.php
if (!defined('ABSPATH')) { exit; }

function rpmrdef_check_abuse_api(){

    // IP que você quer verificar 
    $ipToCheck = rpmrdef_get_client_ip();

    // Sua chave de API do AbuseIPDB
    $apiKey = get_option('rpmrdef_abuseipdb_token', '');

    // Endpoint da API de check
    $url = "https://api.abuseipdb.com/api/v2/check?" .
    http_build_query([
        'ipAddress'    => $ipToCheck,
        'maxAgeInDays' => 90, // opcional (dias considerados para relatórios)
    ]);

    // Inicializa cURL
    $ch = curl_init();

    // Configurações do cURL
    curl_setopt_array($ch, [
        CURLOPT_URL            => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => [
            "Key: $apiKey",
            "Accept: application/json"
        ],
    ]);

    // Executa a requisição
    $response = curl_exec($ch);

    // Captura o código HTTP da resposta
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    if ($httpCode !== 200) {
        // Tratamento de erro
        echo "Erro ao consultar API, HTTP Code: $httpCode\n";
        echo "Resposta: $response\n";
        curl_close($ch);
        exit(1);
    }
    
    // Fecha cURL
    curl_close($ch);
    
    // Decodifica JSON
    return json_decode($response, true);
    
}
