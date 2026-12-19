<?php
// functions/rpmrdef_telegram_send_toggle_message.php
if (!defined('ABSPATH')) { exit; }

/**
 * Monta (e envia ou edita) a mensagem de UMA proteção.
 * Passe $message_id para editar uma mensagem existente em vez de criar uma nova.
 */
function rpmrdef_telegram_send_toggle_message(int $chat_id, string $key, string $label, ?int $message_id = null): void {
    $is_on = ((int) get_option($key, 1)) === 1;

    $text = sprintf(
        "🛡️ <b>%s</b>\nStatus: %s",
        esc_html($label),
        $is_on ? '✅ Ativado' : '⛔ Desativado'
    );

    $keyboard = new \Longman\TelegramBot\Entities\InlineKeyboard([
        [
            'text'          => $is_on ? '🔴 Desativar' : '🟢 Ativar',
            'callback_data' => 'rpmrdef_toggle:' . $key,
        ],
    ]);

    $payload = [
        'chat_id'      => $chat_id,
        'text'         => $text,
        'parse_mode'   => 'HTML',
        'reply_markup' => $keyboard,
    ];

    if ($message_id !== null) {
        $payload['message_id'] = $message_id;
        \Longman\TelegramBot\Request::editMessageText($payload);
    } else {
        \Longman\TelegramBot\Request::sendMessage($payload);
    }
}

