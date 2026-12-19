<?php
// functions/rpmrdef_telegram_list_config.php
if (!defined('ABSPATH')) { exit; }

/**
 * Config de cada "entidade" listável — nomes de tabela/coluna batendo
 * exatamente com o schema SQL (rpmrdef_ipcontrol usa `data`, rpmrdef_links usa
 * `created_at`; ipcontrol tem constante própria, links não, igual no
 * rpmrdef_db_add_link()/rpmrdef_db_delete_link() originais).
 */
function rpmrdef_telegram_list_config(string $entity): ?array {
    global $wpdb;

    if ($entity === 'ip') {
        return [
            'table'    => $wpdb->prefix . RPMRDEF_TABLE_IPCONTROL,
            'date_col' => 'data',
        ];
    }

    if ($entity === 'link') {
        return [
            'table'    => $wpdb->prefix . 'rpmrdef_links',
            'date_col' => 'created_at',
        ];
    }

    return null;
}

