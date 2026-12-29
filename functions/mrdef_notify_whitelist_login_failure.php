<?php 
// functions/mrdef_notify_whitelist_login_failure.php
if (!defined('ABSPATH')) { exit; }

function mrdef_notify_whitelist_login_failure($username) {

    // Obtém IP do cliente
    if (!function_exists('mrdef_get_client_ip')) {
        return;
    }

    $ip = mrdef_get_client_ip();

    // Verifica se o IP está na whitelist (permitido)
    if (!function_exists('mrdef_is_listed')) {
        return;
    }

    $is_whitelisted = mrdef_is_listed($ip, 'white', 'não');

    if (!$is_whitelisted) {
        return;
    }

    // Motivo detalhado
    $reason = sprintf(
        'Whitelist: erro de senha no login (usuário: %s)',
        sanitize_user($username)
    );

    // Envia notificação (Telegram / Webhook)
    if (function_exists('mrdef_notify_if_severe')) {
        mrdef_notify_if_severe($ip, $reason);
    }
}
