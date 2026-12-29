<?php
// functions/rpmrdef_telegram_handle_list_callback.php
if (!defined('ABSPATH')) { exit; }

/**
 * Ponto de entrada chamado por rpmrdef_telegram_handle_callback_query() (em
 * panel.php) quando o callback_data começa com "rpmrdef_list:" (navegação de
 * página) ou "rpmrdef_del:" (excluir uma linha). A autorização já foi checada
 * lá antes de chegar aqui.
 */
function rpmrdef_telegram_handle_list_callback(\Longman\TelegramBot\Entities\CallbackQuery $callback_query, string $data) {
    $parts  = explode(':', $data);
    $action = $parts[0] ?? '';
    $message = $callback_query->getMessage();

    if ($action === 'rpmrdef_list' && count($parts) === 4 && $message) {
        [, $entity, $list, $page] = $parts;
        rpmrdef_telegram_send_list(
            (int) $message->getChat()->getId(),
            $entity,
            $list,
            (int) $page,
            (int) $message->getMessageId()
        );
        return $callback_query->answer();
    }

    if ($action === 'rpmrdef_del' && count($parts) === 5) {
        [, $entity, $id, $list, $page] = $parts;

        if ($entity === 'ip' && function_exists('rpmrdef_db_delete_ip')) {
            rpmrdef_db_delete_ip((int) $id);
        } elseif ($entity === 'link' && function_exists('rpmrdef_db_delete_link')) {
            rpmrdef_db_delete_link((int) $id);
        }

        if ($message) {
            rpmrdef_telegram_send_list(
                (int) $message->getChat()->getId(),
                $entity,
                $list,
                (int) $page,
                (int) $message->getMessageId()
            );
        }

        return $callback_query->answer(['text' => '🗑 Removido.']);
    }

    return null; // callback_data não reconhecido; quem chamou decide o fallback
}

