<?php
// functions/rpmrdef_get_toggle_labels.php
if (!defined('ABSPATH')) { exit; }

/**
 * Lista única de proteções controláveis (por checkbox no admin E por botão
 * no Telegram). Fonte única de verdade — includes/admin/settings.php usa
 * esta mesma função em vez de um array duplicado.
 */
function rpmrdef_get_toggle_labels(): array {
    return [
        'rpmrdef_enabled'                 => 'Ativar Proteção',
        'rpmrdef_2fa_enabled'             => 'Ativar Autenticação',
        'rpmrdef_webhook_enabled'         => 'Alertas via Telegram',
        'rpmrdef_enable_heuristics'       => 'Bloquear Heuristica',
        'rpmrdef_vpn_proxy_block_enabled' => 'Bloquear VPN',
        'rpmrdef_enable_useragent_filter' => 'Filtrar User-Agent',
        'rpmrdef_reputation_enabled'      => 'Habilitar Reputação',
        'rpmrdef_enable_httponly'         => 'Proteger XSS',
        'rpmrdef_block_wp_admin'          => 'Proteger wp-admin',
        'rpmrdef_block_admin_ajax'        => 'Proteger admin-ajax',
        'rpmrdef_allow_residential_only'  => 'Somente Residencia',
    ];
}

