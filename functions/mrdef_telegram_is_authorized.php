<?php
// functions/mrdef_telegram_is_authorized.php
if (!defined('ABSPATH')) { exit; }

function mrdef_telegram_is_authorized($sender_id): bool {
    $authorized = trim((string) get_option('mrdef_telegram_chat_id', ''));
    return $authorized !== '' && hash_equals($authorized, (string) $sender_id);
}

