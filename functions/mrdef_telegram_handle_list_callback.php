<?php
// functions/mrdef_telegram_handle_list_callback.php
if (!defined('ABSPATH')) { exit; }

/**
 * Ponto de entrada chamado por mrdef_telegram_handle_callback_query() (em
 * panel.php) quando o callback_data começa com "mrdef_list:" (navegação de
 * página) ou "mrdef_del:" (excluir uma linha). A autorização já foi checada
 * lá antes de chegar aqui.
 */
function mrdef_telegram_handle_list_callback(\Longman\TelegramBot\Entities\CallbackQuery $callback_query, string $data) {
    $parts  = explode(':', $data);
    $action = $parts[0] ?? '';
    $message = $callback_query->getMessage();

    if ($action === 'mrdef_list' && count($parts) === 4 && $message) {
        [, $entity, $list, $page] = $parts;
        mrdef_telegram_send_list(
            (int) $message->getChat()->getId(),
            $entity,
            $list,
            (int) $page,
            (int) $message->getMessageId()
        );
        return $callback_query->answer();
    }

    if ($action === 'mrdef_del' && count($parts) === 5) {
        [, $entity, $id, $list, $page] = $parts;

        if ($entity === 'ip' && function_exists('mrdef_db_delete_ip')) {
            mrdef_db_delete_ip((int) $id);
        } elseif ($entity === 'link' && function_exists('mrdef_db_delete_link')) {
            mrdef_db_delete_link((int) $id);
        }

        if ($message) {
            mrdef_telegram_send_list(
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

