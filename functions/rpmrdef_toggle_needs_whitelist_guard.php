<?php
// functions/rpmrdef_toggle_needs_whitelist_guard.php
if (!defined('ABSPATH')) { exit; }


/**
 * As duas opções que, se ativadas sem nenhum IP na Whitelist, podem travar
 * o acesso ao wp-admin — mesmo espírito da disabled_blk_adm() do settings.php,
 * só que sem "IP de quem está acessando agora" (não existe isso vindo do
 * Telegram: quem chama o webhook é sempre o servidor do Telegram).
 */
function rpmrdef_toggle_needs_whitelist_guard(string $key): bool {
    return in_array($key, ['rpmrdef_enabled', 'rpmrdef_block_wp_admin'], true);
}

