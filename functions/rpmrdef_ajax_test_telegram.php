<?php 
// functions/rpmrdef_ajax_test_telegram.php
if (!defined('ABSPATH')) { exit; }

function rpmrdef_ajax_test_telegram() {

    if (!current_user_can('manage_options')) {
        wp_send_json_error(['message' => 'Permissão negada.'], 403);
    }

    check_ajax_referer('rpmrdef_test_telegram', 'nonce');
    $token = isset($_POST['api']) ? trim(sanitize_text_field(wp_unslash($_POST['api']))) : '';
    $chat_id = isset($_POST['chd']) ? trim(sanitize_text_field(wp_unslash($_POST['chd']))) : '';
    if ($token === '' || $chat_id === '') {
        wp_send_json_error(['message' => 'Informe o ID Telegram e o Token.']);
    }

    $result = rpmrdef_notify_if_severe(
        '127.0.0.1',
        'Teste manual',
        'test',
        [
            'token'   => $token,
            'chat_id' => $chat_id,
        ]
    );

    if (!empty($result['success'])) {
        update_option('rpmrdef_telegram_verified_fingerprint', rpmrdef_telegram_credentials_fingerprint($chat_id, $token), false);
        wp_send_json_success(['message' => $result['message']]);
    }

    wp_send_json_error(['message' => $result['message'] ?? 'Não foi possível validar as credenciais.']);
}

function rpmrdef_telegram_credentials_fingerprint(string $chat_id, string $token): string {
    return hash_hmac('sha256', $chat_id . "\0" . $token, wp_salt('auth'));
}

function rpmrdef_telegram_authentication_is_available(): bool {
    $chat_id = trim((string) get_option('rpmrdef_telegram_chat_id', ''));
    $token = trim((string) get_option('rpmrdef_telegram_token', ''));
    $fingerprint = (string) get_option('rpmrdef_telegram_verified_fingerprint', '');
    $twofactor_chat_id = trim((string) get_option('rpmrdef_2fa_telegram_chat_id', ''));
    $twofactor_token = trim((string) get_option('rpmrdef_2fa_telegram_token', ''));

    return $chat_id !== '' && $token !== '' && $fingerprint !== ''
        && hash_equals($fingerprint, rpmrdef_telegram_credentials_fingerprint($chat_id, $token))
        && $twofactor_chat_id !== '' && $twofactor_token !== '';
}
