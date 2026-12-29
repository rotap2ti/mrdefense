<?php
// functions/rpmrdef_telegram_add_conversation.php
if (!defined('ABSPATH')) { exit; }

/** Inicia o fluxo em duas etapas para inclusão de IP ou link no Telegram. */
function rpmrdef_telegram_start_add_conversation($message, string $type): void
{
    $sender = $message ? $message->getFrom() : null;
    $chat   = $message ? $message->getChat() : null;
    $chat_id = $chat ? (int) $chat->getId() : 0;

    if (!$sender || !$chat || !rpmrdef_telegram_is_authorized($sender->getId())) {
        if ($chat_id) {
            rpmrdef_telegram_reply($chat_id, '⛔ Você não está autorizado a alterar as listas.');
        }
        return;
    }

    if (!in_array($type, ['ip', 'link'], true)) {
        return;
    }

    $key = rpmrdef_telegram_add_conversation_key((int) $sender->getId(), $chat_id);
    set_transient($key, ['type' => $type, 'step' => 'value'], 10 * MINUTE_IN_SECONDS);
    $label = $type === 'ip' ? 'IP' : 'link/caminho';
    rpmrdef_telegram_reply($chat_id, "Envie o {$label} que deseja adicionar. Depois vou perguntar se é <code>white</code> ou <code>black</code>. Digite <code>cancelar</code> para interromper.");
}

/** Processa respostas livres enquanto houver uma inclusão aguardando resposta. */
function rpmrdef_telegram_handle_add_conversation($message): bool
{
    $sender = $message ? $message->getFrom() : null;
    $chat   = $message ? $message->getChat() : null;
    $text   = $message ? trim((string) $message->getText()) : '';
    if (!$sender || !$chat || $text === '') {
        return false;
    }

    $sender_id = (int) $sender->getId();
    $chat_id   = (int) $chat->getId();
    $key       = rpmrdef_telegram_add_conversation_key($sender_id, $chat_id);
    $state     = get_transient($key);
    if (!is_array($state) || !isset($state['type'], $state['step'])) {
        return false;
    }

    // Só o administrador configurado pode continuar esse fluxo.
    if (!rpmrdef_telegram_is_authorized($sender_id)) {
        delete_transient($key);
        rpmrdef_telegram_reply($chat_id, '⛔ Você não está autorizado a alterar as listas.');
        return true;
    }

    if (in_array(strtolower($text), ['cancelar', '/cancelar'], true)) {
        delete_transient($key);
        rpmrdef_telegram_reply($chat_id, 'Cadastro cancelado.');
        return true;
    }

    if ($state['step'] === 'value') {
        $value = trim($text, " \t\n\r\0\x0B()");
        if ($state['type'] === 'ip') {
            $valid = filter_var($value, FILTER_VALIDATE_IP) !== false;
        } else {
            // Aceita o caminho como wp-admin/ e armazena a forma canônica /wp-admin/.
            if ($value !== '' && $value[0] !== '/') {
                $value = '/' . $value;
            }
            $value = function_exists('rpmrdef_is_valid_link') ? rpmrdef_is_valid_link($value) : false;
            $valid = $value !== false;
        }

        if (!$valid) {
            $expected = $state['type'] === 'ip' ? 'um endereço IP válido' : 'um caminho válido iniciado por /';
            rpmrdef_telegram_reply($chat_id, "⚠️ Não reconheci {$expected}. Envie novamente ou digite <code>cancelar</code>.");
            return true;
        }

        $state['value'] = $value;
        $state['step']  = 'list';
        set_transient($key, $state, 10 * MINUTE_IN_SECONDS);
        rpmrdef_telegram_reply($chat_id, 'Agora responda <code>white</code> para liberar ou <code>black</code> para bloquear.');
        return true;
    }

    if ($state['step'] === 'list') {
        $list = strtolower($text);
        if (!in_array($list, ['white', 'black'], true)) {
            rpmrdef_telegram_reply($chat_id, 'Responda somente <code>white</code> ou <code>black</code>, ou digite <code>cancelar</code>.');
            return true;
        }

        delete_transient($key);
        $value = (string) $state['value'];
        if ($state['type'] === 'ip') {
            $ok = function_exists('rpmrdef_db_add_ip')
                ? rpmrdef_db_add_ip($value, $list, $list === 'black' ? 'sim' : 'não', '0')
                : false;
        } else {
            $ok = function_exists('rpmrdef_db_add_link') ? rpmrdef_db_add_link($value, $list) : false;
        }

        $label = $list === 'white' ? 'Whitelist' : 'Blacklist';
        rpmrdef_telegram_reply($chat_id, $ok !== false
            ? '✅ <code>' . esc_html($value) . "</code> adicionado à {$label}."
            : '❌ Não deu para adicionar — o item pode já existir ou a tabela estar indisponível.');
        return true;
    }

    delete_transient($key);
    return false;
}

function rpmrdef_telegram_add_conversation_key(int $sender_id, int $chat_id): string
{
    return 'rpmrdef_tg_add_' . md5($sender_id . ':' . $chat_id);
}
