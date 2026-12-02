<?php
// functions/mrdef_whitelist_has_entries.php
if (!defined('ABSPATH')) { exit; }


function mrdef_whitelist_has_entries(): bool {
    global $wpdb;
    $table = $wpdb->prefix . MRDEF_TABLE_IPCONTROL;
    $count = $wpdb->get_var(
        $wpdb->prepare("SELECT COUNT(*) FROM `{$table}` WHERE list = %s", 'white')
    );
    return ((int) $count) > 0;
}
