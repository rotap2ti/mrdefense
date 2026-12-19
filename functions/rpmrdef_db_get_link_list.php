<?php


/**
 * Retorna os links de uma lista ('white' ou 'black').
 *
 * @return array<int, object{id:int,link:string,list:string}>
 */
function rpmrdef_db_get_link_list(string $type): array
{
    global $wpdb;

    $type  = ($type === 'white') ? 'white' : 'black';
    $table = $wpdb->prefix . 'rpmrdef_links';

    $rows = $wpdb->get_results(
        $wpdb->prepare("SELECT id, link, list FROM {$table} WHERE list = %s ORDER BY id DESC", $type)
    );

    return $rows ?: [];
}
