<?php
// functions/mrdef_get_toggle_labels.php
if (!defined('ABSPATH')) { exit; }

/**
 * Lista única de proteções controláveis (por checkbox no admin E por botão
 * no Telegram). Fonte única de verdade — includes/admin/settings.php usa
 * esta mesma função em vez de um array duplicado.
 */
function mrdef_get_toggle_labels(): array {
    return [
        'mrdef_enabled'                 => 'Ativar Proteção',
        'mrdef_2fa_enabled'             => 'Ativar Autenticação',
        'mrdef_webhook_enabled'         => 'Alertas via Telegram',
        'mrdef_enable_heuristics'       => 'Bloquear Heuristica',
        'mrdef_vpn_proxy_block_enabled' => 'Bloquear VPN',
        'mrdef_enable_useragent_filter' => 'Filtrar User-Agent',
        'mrdef_reputation_enabled'      => 'Habilitar Reputação',
        'mrdef_enable_httponly'         => 'Proteger XSS',
        'mrdef_block_wp_admin'          => 'Proteger wp-admin',
        'mrdef_block_admin_ajax'        => 'Proteger admin-ajax',
        'mrdef_bruteforce_register'     => 'Registrar Brute-Force',
        'mrdef_allow_residential_only'  => 'Somente Residencia',
    ];
}

