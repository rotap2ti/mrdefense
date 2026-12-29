<?php
// functions/mrdef_telegram_get_webhook_secret.php
if (!defined('ABSPATH')) { exit; }

function mrdef_telegram_get_webhook_secret(): string {
    $secret = get_option('mrdef_telegram_webhook_secret', '');
    if ($secret === '') {
        $secret = wp_generate_password(48, false, false);
        update_option('mrdef_telegram_webhook_secret', $secret, false);
    }
    return $secret;
}

