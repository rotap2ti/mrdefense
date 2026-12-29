<?php
// functions/rpmrdef_telegram_webhook_url.php
if (!defined('ABSPATH')) { exit; }

function rpmrdef_telegram_webhook_url(): string {
    return rest_url('rpmrdef/v1/telegram-webhook');
}

