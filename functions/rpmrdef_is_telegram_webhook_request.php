<?php
// functions/rpmrdef_is_telegram_webhook_request.php
if (!defined('ABSPATH')) { exit; }


function rpmrdef_is_telegram_webhook_request(): bool {
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?? '';
    if (strpos($path, '/wp-json/mrdef/v1/telegram-webhook') === false) {
        return false;
    }

    $secret   = get_option('rpmrdef_telegram_webhook_secret', '');
    $received = $_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN'] ?? '';

    return $secret !== '' && hash_equals($secret, $received);
}

