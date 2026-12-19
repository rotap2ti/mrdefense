<?php
// functions/rpmrdef_telegram_get_webhook_secret.php
if (!defined('ABSPATH')) { exit; }

function rpmrdef_telegram_get_webhook_secret(): string {
    $secret = get_option('rpmrdef_telegram_webhook_secret', '');
    if ($secret === '') {
        $secret = wp_generate_password(48, false, false);
        update_option('rpmrdef_telegram_webhook_secret', $secret, false);
    }
    return $secret;
}

