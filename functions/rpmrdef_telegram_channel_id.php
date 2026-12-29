<?php
// functions/rpmrdef_telegram_channel_id.php
if (!defined('ABSPATH')) { exit; }

function rpmrdef_telegram_channel_id(string $key): ?int {
    $value = match ($key) {
        'noticias' => \defined('RPMRDEF_CHANNEL_NOTICIAS') ? RPMRDEF_CHANNEL_NOTICIAS : '',
        'alertas'  => \defined('RPMRDEF_CHANNEL_ALERTAS') ? RPMRDEF_CHANNEL_ALERTAS : '',
        default    => '',
    };

    return ($value === '' || $value === 0 || $value === null) ? null : (int) $value;
}