<?php
// functions/rpmrdef_cap_rqs_xmlrpc.php
if (!defined('ABSPATH')) {
    exit;
}


function rpmrdef_cap_rqs_xmlrpc(): void
{
    /*
     * Verifica se é uma requisição POST.
     */
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        return;
    }

    /*
     * Obtém o caminho solicitado.
     *
     * Usamos REQUEST_URI para identificar diretamente o endpoint.
     */
    $request_uri = $_SERVER['REQUEST_URI'] ?? '';

    $path = wp_parse_url($request_uri, PHP_URL_PATH);

    if ($path !== '/xmlrpc.php') {
        return;
    }

    global $wpdb;

    /*
     * IP de origem.
     *
     * NÃO confie cegamente em HTTP_X_FORWARDED_FOR.
     * Só devemos utilizá-lo quando sabemos que existe um proxy
     * confiável na frente do servidor.
     */
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';

    /*
     * Cabeçalhos principais.
     */
    $method         = $_SERVER['REQUEST_METHOD'] ?? '';
    $user_agent     = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $referer        = $_SERVER['HTTP_REFERER'] ?? '';
    $content_type   = $_SERVER['CONTENT_TYPE'] ?? '';
    $content_length = isset($_SERVER['CONTENT_LENGTH']) ? (int) $_SERVER['CONTENT_LENGTH'] : 0;

    /*
     * Captura os cabeçalhos HTTP disponíveis.
     */
    $headers = [];

    foreach ($_SERVER as $key => $value) {

        if (
            str_starts_with($key, 'HTTP_') ||
            in_array($key, [
                'CONTENT_TYPE',
                'CONTENT_LENGTH'
            ], true)
        ) {
            $headers[$key] = is_scalar($value)
                ? (string) $value
                : '';
        }
    }

    /*
     * Captura o corpo bruto enviado pelo POST.
     *
     * XML-RPC normalmente chega aqui como XML.
     */
    $raw_body = file_get_contents('php://input');

    if ($raw_body === false) {
        $raw_body = '';
    }

    /*
     * Limite de segurança para evitar que um POST gigantesco
     * ocupe espaço excessivo no banco.
     *
     * 1 MB neste exemplo.
     */
    $max_body_size = 1024 * 1024;

    if (strlen($raw_body) > $max_body_size) {

        $raw_body = substr($raw_body, 0, $max_body_size);

        $raw_body .= "\n\n[TRUNCATED BY LOGGER]";
    }

    /*
     * Mascara possíveis credenciais antes de gravar.
     */
    $safe_body = $raw_body;

    /*
     * Remove conteúdo de parâmetros XML-RPC de senha.
     */
//    $safe_body = preg_replace(
    //    '/(<name>\s*password\s*<\/name>\s*<value>.*?<\/value>)/is',
    //    '<name>passwd:</name><value>[REDACTED]</value>',
    //    $safe_body;
//    );

    /*
     * Também mascara parâmetros que eventualmente
     * possam conter credenciais.
     */
//    $sensitive_parameters = [ 'passwd', 'pass', 'pwd', 'token', 'access_token', 'secret' ];
    $sensitive_parameters = [];

    foreach ($sensitive_parameters as $parameter) {
//        $pattern = '/(<name>\s*' . preg_quote($parameter, '/') . '\s*<\/name>\s*<value>.*?<\/value>)/is';
//        $safe_body = preg_replace( $pattern, '<name>' . $parameter . '</name><value>[REDACTED]</value>', $safe_body );
    }

    /*
     * Estrutura que será armazenada como JSON.
     */
    $headers_json = wp_json_encode(
        $headers,
        JSON_UNESCAPED_SLASHES |
        JSON_UNESCAPED_UNICODE
    );

    $post_json = wp_json_encode(
        [
            'raw' => $safe_body
        ],
        JSON_UNESCAPED_SLASHES |
        JSON_UNESCAPED_UNICODE
    );

    /*
     * Grava no banco.
     */
     
    $table = $wpdb->prefix . RPMRDEF_CAP_XMLRPC;
    $wpdb->insert(
        $table,
        [
            'ip'              => sanitize_text_field($ip),
            'method'          => sanitize_text_field($method),
            'uri'             => esc_url_raw($request_uri),
            'user_agent'      => sanitize_text_field($user_agent),
            'referer'         => esc_url_raw($referer),
            'content_type'    => sanitize_text_field($content_type),
            'content_length'  => $content_length,
            'request_headers' => $headers_json,
            'post_data'       => $post_json,
            'created_at'      => current_time('mysql', true),
        ],
        [
            '%s',
            '%s',
            '%s',
            '%s',
            '%s',
            '%s',
            '%d',
            '%s',
            '%s',
            '%s',
        ]
    );
}