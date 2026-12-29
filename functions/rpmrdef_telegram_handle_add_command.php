<?php
// functions/rpmrdef_telegram_handle_add_command.php
if (!defined('ABSPATH')) { exit; }

function rpmrdef_telegram_handle_add_command(int $chat_id, string $command, string $text): void {
    $parsed = rpmrdef_telegram_parse_add_args($text);

    if ($parsed === null) {
        $usage = ($command === '/add_ip') ? '/add_ip 1.2.3.4 white' : '/add_link /pagina?id=1 white';
        rpmrdef_telegram_reply($chat_id, "Uso: <code>{$usage}</code> (lista: <code>white</code> ou <code>black</code>)");
        return;
    }

    [$value, $list] = $parsed;
    $list_label = ($list === 'white') ? 'Whitelist' : 'Blacklist';

    if ($command === '/add_ip') {
        if (!filter_var($value, FILTER_VALIDATE_IP)) {
            rpmrdef_telegram_reply($chat_id, '⚠️ IP inválido: <code>' . esc_html($value) . '</code>');
            return;
        }
        // Mesma convenção usada no resto do plugin: isblock='sim' só quando
        // a entrada é efetivamente pra blacklist; range fica '0' (IP único)
        // já que o comando não tem como especificar uma faixa.
        $ok = function_exists('rpmrdef_db_add_ip')
            ? rpmrdef_db_add_ip($value, $list, $list === 'black' ? 'sim' : 'não', '0')
            : false;
    } else {
        $ok = function_exists('rpmrdef_db_add_link') ? rpmrdef_db_add_link($value, $list) : false;
    }

    rpmrdef_telegram_reply(
        $chat_id,
        $ok !== false
            ? "✅ <code>" . esc_html($value) . "</code> adicionado à {$list_label}."
            : '❌ Não deu pra adicionar — provavelmente já existe (as tabelas têm restrição de unicidade).'
    );
}

