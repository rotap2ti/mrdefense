<?php
// functions/rpmrdef_telegram_webhook_handle.php
if (!defined('ABSPATH')) { exit; }

function rpmrdef_telegram_webhook_handle(\WP_REST_Request $request) {
    $raw_body = $request->get_body();
//    error_log('[Mr Defense][telegram] webhook_handle chamado | body: ' . substr($raw_body, 0, 300));

    $telegram = rpmrdef_telegram_get_instance();
    if ($telegram === null) {
 //       error_log('[Mr Defense][telegram] rpmrdef_telegram_get_instance() retornou null (token não configurado ou vendor/autoload.php não encontrado)');
        return new \WP_REST_Response(['ok' => false], 200);
    }

    $body = json_decode($raw_body, true);
    if (!is_array($body)) {
//        error_log('[Mr Defense][telegram] body não é JSON válido: ' . json_last_error_msg());
        return new \WP_REST_Response(['ok' => false], 200);
    }

    try {
        $update = new \Longman\TelegramBot\Entities\Update($body, '');
    } catch (\Throwable $e) {
//        error_log('[Mr Defense][telegram] Update inválido: ' . $e->getMessage());
        return new \WP_REST_Response(['ok' => false], 200);
    }

    $type = $update->getUpdateType();
//    error_log('[Mr Defense][telegram] update_type: ' . var_export($type, true));

    switch ($type) {
        case 'callback_query':
        case 'message':
            $telegram->processUpdate($update);
//            error_log(sprintf("[Mr Defense][telegram] processUpdate:\n%s", $update));
            break;
    
        case 'channel_post':
            rpmrdef_telegram_process_channel_post($update, $telegram);
//            error_log(sprintf("[Mr Defense][telegram] rpmrdef_telegram_process_channel_post.\nUP:%s", $update));
            break;
    
        default:
            error_log('[Mr Defense][telegram] update_type sem handler, ignorado.');
    }
    
    // Sempre 200 pro Telegram: evita reenvio automático do mesmo update por erro nosso.
    return new \WP_REST_Response(['ok' => true], 200);
}