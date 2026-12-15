<?php
// functions/mrdef_telegram_channel_id.php
if (!defined('ABSPATH')) { exit; }

function mrdef_telegram_channel_id(string $key): ?int {
    $value = match ($key) {
        'noticias' => \defined('MRDEF_CHANNEL_NOTICIAS') ? MRDEF_CHANNEL_NOTICIAS : '',
        'alertas'  => \defined('MRDEF_CHANNEL_ALERTAS') ? MRDEF_CHANNEL_ALERTAS : '',
        default    => '',
    };

    return ($value === '' || $value === 0 || $value === null) ? null : (int) $value;
}