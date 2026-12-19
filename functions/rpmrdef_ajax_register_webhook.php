<?php
// functions/rpmrdef_ajax_register_webhook.php
if (!defined('ABSPATH')) { exit; }

function rpmrdef_ajax_register_webhook() {
    if (!current_user_can('manage_options')) {
        wp_send_json_error(['message' => 'Permissão negada']);
    }
    check_ajax_referer('rpmrdef_settings_nonce');

    $telegram = rpmrdef_telegram_get_instance();
    if ($telegram === null) {
        wp_send_json_error(['message' => 'Configure e salve o Token do Telegram antes de ativar o bot.']);
    }

    if (trim((string) get_option('rpmrdef_telegram_chat_id', '')) === '') {
        wp_send_json_error(['message' => 'Configure e salve o ID do Telegram (chat_id) antes de ativar o bot.']);
    }

    try {
        $result = $telegram->setWebhook(rpmrdef_telegram_webhook_url(), [
            'secret_token' => rpmrdef_telegram_get_webhook_secret(),
        ]);
    } catch (\Longman\TelegramBot\Exception\TelegramException $e) {
        wp_send_json_error(['message' => $e->getMessage()]);
    }

    if (!$result->isOk()) {
        wp_send_json_error(['message' => $result->getDescription() ?: 'O Telegram recusou o webhook.']);
    }

    wp_send_json_success(['message' => 'Webhook registrado com sucesso. Envie /painel para o bot no Telegram.']);
}

