<?php
// functions/mrdef_telegram_attack_count.php
if (!defined('ABSPATH')) { exit; }

/**
 * Returns the number of captured attempts for a supported attack type.
 * Returns null when the type is unknown or its table cannot be queried.
 */
function mrdef_telegram_attack_count(string $type): ?int
{
    global $wpdb;

    $table_suffixes = [
        'batch'      => MRDEF_TABLE_BATCHLOG,
        'bruteforce' => MRDEF_TABLE_BFORCE,
        'xmlrpc'     => MRDEF_CAP_XMLRPC,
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
