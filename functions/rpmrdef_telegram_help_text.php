<?php
// functions/rpmrdef_telegram_help_text.php
if (!defined('ABSPATH')) { exit; }

function rpmrdef_telegram_help_text(): string {
    $lines = [
        '<b>Comandos disponíveis</b>',
        '',
        '/painel — liga/desliga cada proteção do site',
        '/ips_liberados — lista os IPs na whitelist',
        '/ips_bloqueados — lista os IPs na blacklist',
        '/links_liberados — lista os links na whitelist',
        '/links_bloqueados — lista os links na blacklist',
        '/add_ip — inicia o cadastro de IP e pergunta a lista (white/black)',
        '/add_link — inicia o cadastro de link e pergunta a lista (white/black)',
        '/batch — conta Batch REST e requisições não autenticadas ao wp-admin',
        '/ultimos_ataques — lista os cinco ataques mais recentes',
        '/bruteforce — mostra tentativas de força bruta registradas',
        '/xmlrpc — mostra tentativas de ataque XML-RPC registradas',
        '/status — mostra IPs e navegadores distintos por mês',
        '/help — mostra esta lista de novo',
    ];
    return implode("\n", $lines);
}

