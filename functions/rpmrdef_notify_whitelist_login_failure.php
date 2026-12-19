<?php 
// functions/rpmrdef_notify_whitelist_login_failure.php
if (!defined('ABSPATH')) { exit; }

function rpmrdef_notify_whitelist_login_failure($username) {

    // Obtém IP do cliente
    if (!function_exists('rpmrdef_get_client_ip')) {
        return;
    }

    $ip = rpmrdef_get_client_ip();

    // Verifica se o IP está na whitelist (permitido)
    if (!function_exists('rpmrdef_is_listed')) {
        return;
    }

    $is_whitelisted = rpmrdef_is_listed($ip, 'white', 'não');

    if (!$is_whitelisted) {
        return;
    }

    // Motivo detalhado
    $reason = sprintf(
        'Whitelist: erro de senha no login (usuário: %s)',
        sanitize_user($username)
    );

    // Envia notificação (Telegram / Webhook)
    if (function_exists('rpmrdef_notify_if_severe')) {
        rpmrdef_notify_if_severe($ip, $reason);
    }
}
