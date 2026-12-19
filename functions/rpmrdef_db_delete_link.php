<?php
// functions/rpmrdef_db_delete_link.php
if (!defined('ABSPATH')) { exit; }

/**
 * Remove um link pelo ID.
 */
function rpmrdef_db_delete_link(int $id): bool
{
    global $wpdb;
    $table = $wpdb->prefix . 'rpmrdef_links';
    $result = $wpdb->delete($table, ['id' => $id], ['%d']);
    return $result !== false;
}