<?php
// functions/rpmrdef_telegram_webhook_permission.php
if (!defined('ABSPATH')) { exit; }

function rpmrdef_telegram_webhook_permission(\WP_REST_Request $request) {
    $expected = get_option('rpmrdef_telegram_webhook_secret', '');
    $received = (string) $request->get_header('X-Telegram-Bot-Api-Secret-Token');
    $allowed  = ($expected !== '' && hash_equals($expected, $received));

    error_log(sprintf(
        '[Mr Defense][telegram] permission_callback -> %s | secret recebido: %s | secret esperado: %s | ip: %s | user-agent: %s',
        $allowed ? 'LIBERADO' : 'BLOQUEADO',
        $received === '' ? '(header ausente)' : substr($received, 0, 6) . '…',
        $expected === '' ? '(rpmrdef_telegram_webhook_secret não configurado)' : substr($expected, 0, 6) . '…',
        $request->get_header('x-forwarded-for') ?: ($_SERVER['REMOTE_ADDR'] ?? '?'),
        $request->get_header('user-agent') ?: '?'
    ));

    if (!$allowed) {
        return new \WP_Error('rpmrdef_forbidden', 'Assinatura inválida.', ['status' => 403]);
    }

    return true;
}