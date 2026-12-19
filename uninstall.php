<?php
/**
 * Cleanup Mr Defense data when the plugin is uninstalled.
 */

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

global $wpdb;

$rpmrdef_cleanup_site = static function () use ($wpdb): void {
    // These table suffixes match the tables created by the plugin.
    $table_suffixes = [
        'rpmrdef_ipcontrol',
        'rpmrdef_denial_logs',
        'rpmrdef_log_reg',
        'rpmrdef_cap_xml',
        'rpmrdef_bforce',
        'rpmrdef_batch_logs',
        'rpmrdef_links',
        'rpmrdef_ip_geo_cache',
    ];

    foreach ($table_suffixes as $suffix) {
        $table = $wpdb->prefix . $suffix;
        $wpdb->query("DROP TABLE IF EXISTS `{$table}`");
    }

    // Remove plugin settings and transient records from this site's options table.
    $option_prefixes = [
        'rpmrdef_',
        '_transient_rpmrdef_',
        '_transient_timeout_rpmrdef_',
        '_site_transient_rpmrdef_',
        '_site_transient_timeout_rpmrdef_',
    ];

    $conditions = [];
    $values     = [];

    foreach ($option_prefixes as $prefix) {
        $conditions[] = 'option_name LIKE %s';
        $values[]     = $wpdb->esc_like($prefix) . '%';
    }

    $sql = 'SELECT option_name FROM ' . $wpdb->options
        . ' WHERE ' . implode(' OR ', $conditions);
    $option_names = $wpdb->get_col($wpdb->prepare($sql, $values));

    foreach ($option_names as $option_name) {
        delete_option($option_name);
    }
};

if (is_multisite()) {
    $site_ids = get_sites([
        'fields' => 'ids',
        'number' => 0,
    ]);

    foreach ($site_ids as $site_id) {
        switch_to_blog((int) $site_id);
        $rpmrdef_cleanup_site();
        restore_current_blog();
    }
} else {
    $rpmrdef_cleanup_site();
}
