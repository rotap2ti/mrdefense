<?php 
// functions/rpmrdef_notify_if_severe.php
if (!defined('ABSPATH')) { exit; }

function rpmrdef_notify_if_severe(string $ip, string $reason, ?string $bypass = null, array $test_args = [], array $extra_values = []) {

    // Verifica se webhook está habilitado
    if ((int) get_option('rpmrdef_webhook_enabled', 1) !== 1 && $bypass !== 'test') {
        return false;
    }

    // Validação básica do IP
    if (!filter_var($ip, FILTER_VALIDATE_IP)) {
        return ['success' => false, 'message' => 'IP inválido'];
    }

    // Modo TESTE (override seguro)
    if ($bypass === 'test') {

        $token   = isset($test_args['token']) ? trim(sanitize_text_field($test_args['token'])) : '';
        $chat_id = isset($test_args['chat_id']) ? trim(sanitize_text_field($test_args['chat_id'])) : '';

        if (!$token || !$chat_id) {
            return ['success' => false, 'message' => 'Token ou Chat ID inválido'];
        }
    } else {
        // Define token e chat padrão
        $token   = trim((string) get_option('rpmrdef_telegram_token', ''));
        $chat_id = trim((string) get_option('rpmrdef_telegram_chat_id', ''));
    }

    // Linha separadora
    if ($bypass === 'line') {
        $message = '------------------------------';
    } else {

        $type = rpmrdef_message_type_for_reason($reason);
        $values = array_merge(rpmrdef_message_values($ip, $reason, $type), $extra_values);
        $values['{type}'] = $bypass === 'test' ? 'Teste de envio' : ($values['{type}'] ?? 'Bloqueio severo');
        $fallback = $type === 'abuseip' ? 'Pontuação AbuseIPDB: {abuseConfidenceScore}' : '';
        $values['{message}'] = rpmrdef_message_for_channel($type, 'telegram', $values, $fallback);
        $template = (string) get_option('rpmrdef_telegram_message_template', "❌ {type}\n{message}\nIP: {ip}\nMotivo: {reason}\nURL: {url}\nData: {date}");
        // Preserve legacy custom templates while adding the selected event text.
        if (strpos($template, '{message}') === false) $template .= "\n{message}";
        $message = strtr($template, $values);
    }

    // Payload Telegram
    $payload = [
        'chat_id'                  => $chat_id,
        'text'                     => $message,
        'disable_web_page_preview' => true,
    ];

    // Envio
    $response = wp_remote_post(
        "https://api.telegram.org/bot{$token}/sendMessage",
        [
            'timeout' => 5,
            'body'    => $payload,
        ]
    );

    // Erro HTTP / WP_Error
    if (is_wp_error($response)) {
        return [
            'success' => false,
            'message' => $response->get_error_message(),
        ];
    }

    $code = wp_remote_retrieve_response_code($response);
    $body = wp_remote_retrieve_body($response);

    if ($code !== 200) {
        return [
            'success' => false,
            'message' => "Erro Telegram (HTTP {$code})",
            'body'    => $body,
        ];
    }

    return [
        'success' => true,
        'message' => ($bypass === 'test')
            ? 'Teste realizado com sucesso'
            : 'Notificação enviada',
    ];
}
