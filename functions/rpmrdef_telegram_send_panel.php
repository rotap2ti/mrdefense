<?php
// functions/rpmrdef_telegram_send_panel.php
if (!defined('ABSPATH')) { exit; }

/**
 * Envia ou atualiza um painel único com os controles em grade, três por linha.
 */
function rpmrdef_telegram_send_panel(int $chat_id, ?int $message_id = null): void {
    $panel_ids = get_option('rpmrdef_telegram_panel_message_ids', []);
    if (!is_array($panel_ids)) {
        $panel_ids = [];
    }

    // /painel reuses the last panel for this chat; callbacks pass their own ID.
    if ($message_id === null && isset($panel_ids[(string) $chat_id])) {
        $message_id = absint($panel_ids[(string) $chat_id]);
    }

    $labels       = rpmrdef_get_toggle_labels();
    $keyboard_rows = [];
    $button_row    = [];
    $lines         = [
        "<b>Mr Defense — Painel de proteções</b>",
        '🔵 Ativo  |  🔴 Inativo',
        '',
    ];

    $number = 0;
    foreach ($labels as $key => $label) {
        $number++;
        $is_on = ((int) get_option($key, 1)) === 1;
        $icon  = $is_on ? '🔵' : '🔴';

        $lines[] = sprintf('%s <b>%d.</b> %s', $icon, $number, esc_html($label));

        $button_row[] = [
            'text'          => $icon . ' ' . $number,
            'callback_data' => 'rpmrdef_toggle:' . $key,
        ];

        if (count($button_row) === 3) {
            $keyboard_rows[] = $button_row;
            $button_row = [];
        }
    }

    if ($button_row !== []) {
        $keyboard_rows[] = $button_row;
    }

    $payload = [
        'chat_id'      => $chat_id,
        'text'         => implode("\n", $lines),
        'parse_mode'   => 'HTML',
        'reply_markup' => new \Longman\TelegramBot\Entities\InlineKeyboard(...$keyboard_rows),
    ];

    if ($message_id !== null) {
        $payload['message_id'] = $message_id;
        $response = \Longman\TelegramBot\Request::editMessageText($payload);

        if ($response->isOk()) {
            $panel_ids[(string) $chat_id] = $message_id;
            update_option('rpmrdef_telegram_panel_message_ids', $panel_ids, false);
            return;
        }

        $description = strtolower((string) $response->getDescription());

        // Telegram can reject an unchanged panel; it is already up to date.
        if (strpos($description, 'message is not modified') !== false) {
            $panel_ids[(string) $chat_id] = $message_id;
            update_option('rpmrdef_telegram_panel_message_ids', $panel_ids, false);
            return;
        }

        // If Telegram no longer allows editing this message, replace the saved panel.
        $message_is_stale =
            strpos($description, 'message to edit not found') !== false
            || strpos($description, "message can't be edited") !== false
            || strpos($description, 'message is too old') !== false;

        if (!$message_is_stale) {
            return;
        }

        unset($panel_ids[(string) $chat_id]);
        if ($panel_ids === []) {
            delete_option('rpmrdef_telegram_panel_message_ids');
        } else {
            update_option('rpmrdef_telegram_panel_message_ids', $panel_ids, false);
        }
        unset($payload['message_id']);
    }

    $response = \Longman\TelegramBot\Request::sendMessage($payload);
    if (!$response->isOk()) {
        return;
    }

    $result = $response->getResult();
    if ($result && method_exists($result, 'getMessageId')) {
        $panel_ids[(string) $chat_id] = (int) $result->getMessageId();
        update_option('rpmrdef_telegram_panel_message_ids', $panel_ids, false);
    }
}

