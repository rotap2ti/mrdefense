<?php
// rpmrdef_2fa_send_telegram_code.php
if (!defined('ABSPATH')) { exit; }


function rpmrdef_2fa_send_telegram_code($code) {
    $chat_id = trim((string) get_option('rpmrdef_2fa_telegram_chat_id', ''));
    $token   = trim((string) get_option('rpmrdef_2fa_telegram_token', ''));

    if ($chat_id === '' || $token === '') {
        return false;
    }

    $ip = function_exists('rpmrdef_get_client_ip') ? rpmrdef_get_client_ip() : ( $_SERVER['REMOTE_ADDR'] ?? 'unknown' );
    $message =
        "🔐 <b>Mr Defense - 2FA</b>\n\n"
        . "IP: <code>"
        . esc_html($ip)
        . "</code>\n\n"
        . "Seu código de autenticação é:\n\n"
        . "<code>"
        . esc_html($code)
        . "</code>\n\n"
        . "⏱ Validade: ". (int) (RPMRDEF_2FA_CODE_TTL / 60) ." minutos.\n" 
        . "⚠️ Não compartilhe este código.";

    $response = wp_remote_post("https://api.telegram.org/bot{$token}/sendMessage", [
        'timeout' => 10,
        'body'    => [
            'chat_id' => $chat_id,
            'text'    => $message,
            'parse_mode' => 'HTML',


        ],
    ]);

    if (is_wp_error($response)) {
        return false;
    }
    if ((int) wp_remote_retrieve_response_code($response) !== 200) {
        return false;
    }

    $body = json_decode(wp_remote_retrieve_body($response), true);
    return !empty($body['ok']);
}