<?php
// functions/rpmrdef_telegram_is_authorized.php
if (!defined('ABSPATH')) { exit; }

function rpmrdef_telegram_is_authorized($sender_id): bool {
    $authorized = trim((string) get_option('rpmrdef_telegram_chat_id', ''));
    return $authorized !== '' && hash_equals($authorized, (string) $sender_id);
}

