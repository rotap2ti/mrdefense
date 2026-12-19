<?php 
// functions/rpmrdef_db_set_logreg.php
if (!defined('ABSPATH')) { exit; }

function rpmrdef_db_set_logreg() {
    global $wpdb;
    
    $heuristic = rpmrdef_should_block_by_heuristics();

    // Obtém o IP e sanitiza
    $ip = rpmrdef_get_client_ip() ?? exit;
    $ip = sanitize_text_field($ip); 

    // Obtém a URI requisitada e sanitiza
    $req_url = $_SERVER['REQUEST_URI'] ?? exit;
    $req_url = esc_url_raw($req_url); 

    // Obtém o User Agent e sanitiza
    $def_hua = $_SERVER['HTTP_USER_AGENT'] ?? exit;
    $def_hua = sanitize_text_field($def_hua); 

    // Obtém a data/hora atual no formato do WordPress (baseado no fuso horário do WP)
    $data_atual = current_time('mysql'); 

    $geo = function_exists('rpmrdef_ip_geo_lookup') ? rpmrdef_ip_geo_lookup($ip) : rpmrdef_get_geolocation($ip);
    $pais = $geo["country_code2"] ?? 'ND';
    $pais = sanitize_text_field($pais);
    
    $isp = $geo['isp'] ?? 'N/D';
    $isp = sanitize_text_field($isp);

    // Define o nome da tabela (use a constante definida)
    $tablr = $wpdb->prefix . RPMRDEF_TABLE_LOGR; 

    $data = [
        'ipv4'    => $ip,
        'data'    => $data_atual, 
        'pais'    => $pais,
        'isp'     => $isp,
        'r_uri'   => $req_url, 
        'browser' => $def_hua, 
        'heuristic' => $heuristic, 
    ];

    $format = [
        '%s', // ipv4 (string)
        '%s', // data (datetime/string)
        '%s', // pais (string)
        '%s', // isp (string)
        '%s', // r_uri (string)
        '%s', // browser (string)
        '%s', // heuristic (string)
    ];
    
    if (!$wpdb->insert($tablr, $data, $format)) {
        // Loga o erro, se a inserção falhar
        error_log("mrdef Log Insert Error: " . $wpdb->last_error);
    }
}
