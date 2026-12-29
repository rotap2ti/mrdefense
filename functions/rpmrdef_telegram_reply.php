<?php
// functions/rpmrdef_telegram_reply.php
if (!defined('ABSPATH')) { exit; }

function rpmrdef_telegram_reply(int $chat_id, string $text): void {
    \Longman\TelegramBot\Request::sendMessage([
        'chat_id'    => $chat_id,
        'text'       => $text,
        'parse_mode' => 'HTML',
    ]);
}

