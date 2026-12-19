<?php
// functions/rpmrdef_telegram_attack_count.php
if (!defined('ABSPATH')) { exit; }

/**
 * Returns the number of captured attempts for a supported attack type.
 * Returns null when the type is unknown or its table cannot be queried.
 */
function rpmrdef_telegram_attack_count(string $type): ?int
{
    global $wpdb;

    $table_suffixes = [
        'batch'      => RPMRDEF_TABLE_BATCHLOG,
        'bruteforce' => RPMRDEF_TABLE_BFORCE,
        'xmlrpc'     => RPMRDEF_CAP_XMLRPC,
    ];

    if (!isset($table_suffixes[$type])) {
        return null;
    }

    $table = $wpdb->prefix . $table_suffixes[$type];
    $count = $wpdb->get_var("SELECT COUNT(*) FROM `{$table}`");

    if ($count === null || $count === false) {
        return null;
    }

    return (int) $count;
}
