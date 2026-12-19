<?php 
// functions/rpmrdef_db_add_link.php
if (!defined('ABSPATH')) { exit; }

function rpmrdef_db_add_link(string $link, string $list): bool
{
    global $wpdb;

    $table = $wpdb->prefix . 'rpmrdef_links';
    $list  = ($list === 'white') ? 'white' : 'black';

    $result = $wpdb->insert( $table, [ 'link' => $link, 'list' => $list, ], ['%s', '%s'] );

    return $result !== false;
}

