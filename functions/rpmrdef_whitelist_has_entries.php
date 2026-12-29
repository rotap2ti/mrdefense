<?php
// functions/rpmrdef_whitelist_has_entries.php
if (!defined('ABSPATH')) { exit; }


function rpmrdef_whitelist_has_entries(): bool {
    global $wpdb;
    $table = $wpdb->prefix . RPMRDEF_TABLE_IPCONTROL;
    $count = $wpdb->get_var(
        $wpdb->prepare("SELECT COUNT(*) FROM `{$table}` WHERE list = %s", 'white')
    );
    return ((int) $count) > 0;
}
