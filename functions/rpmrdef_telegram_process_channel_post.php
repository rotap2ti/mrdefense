<?php
// functions/rpmrdef_telegram_process_channel_post.php
if (!defined('ABSPATH')) { exit; }

function rpmrdef_telegram_process_channel_post( \Longman\TelegramBot\Entities\Update $update, \Longman\TelegramBot\Telegram $telegram ): void {
    $channel_post = $update->getChannelPost();
    if ($channel_post === null) {
        return;
    }

    $chat_id = (string) $channel_post->getChat()->getId();
    $known   = [
        (string) rpmrdef_telegram_channel_id('noticias'),
        (string) rpmrdef_telegram_channel_id('alertas'),
    ];
    if (!in_array($chat_id, $known, true)) {
        error_log('[Mr Defense][telegram] channel_post de chat não gerenciado, ignorado: ' . $chat_id);
    //    return;
    }

    $admin_id = (int) trim((string) get_option('rpmrdef_telegram_chat_id', ''));
    if ($admin_id <= 0) {
        return;
    }

    $raw = json_decode($update->toJson(), true);
    $raw['message'] = $raw['channel_post'];
    unset($raw['channel_post']);
    $raw['message']['from'] = ['id' => $admin_id, 'is_bot' => false, 'first_name' => 'Canal'];

    $telegram->processUpdate(new \Longman\TelegramBot\Entities\Update($raw, ''));
}