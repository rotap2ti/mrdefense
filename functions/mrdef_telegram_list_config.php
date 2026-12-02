<?php
// functions/mrdef_telegram_list_config.php
if (!defined('ABSPATH')) { exit; }

/**
 * Config de cada "entidade" listável — nomes de tabela/coluna batendo
 * exatamente com o schema SQL (mrdef_ipcontrol usa `data`, mrdef_links usa
 * `created_at`; ipcontrol tem constante própria, links não, igual no
 * mrdef_db_add_link()/mrdef_db_delete_link() originais).
 */
function mrdef_telegram_list_config(string $entity): ?array {
    global $wpdb;

    if ($entity === 'ip') {
        return [
            'table'    => $wpdb->prefix . MRDEF_TABLE_IPCONTROL,
            'date_col' => 'data',
        ];
    }

    if ($entity === 'link') {
        return [
            'table'    => $wpdb->prefix . 'mrdef_links',
            'date_col' => 'created_at',
        ];
    }

    return null;
}

