<?php
// mr-defense.php
/*
 *
 * @wordpress-plugin
 * Author:            Rota Paralela
 * Author URI:        https://rotaparalela.com.br/
 * Plugin URI:        https://github.com/rotap2ti/mrdefense
 * Plugin Name:       Mr Defense
 * Tags:              Security, Firewall, Activity log
 * Description:       Firewall L7 criado por Rota Paralela para controle de acesso ao wp-admin, admin-ajax e endpoints críticos via IP, reputação e heurística.
 * Version:           1.0.2
 * Stable tag:        1.0.2
 * Tested up to:      6.9
 * License:           GPLv2 or later
 * Text Domain:       mr-defense
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
    $scheme = 'https';
} elseif (!empty($_SERVER['REQUEST_SCHEME']) && $_SERVER['REQUEST_SCHEME'] !== null) {
    $scheme = 'https';
} elseif (!empty($_SERVER['HTTP_X_FORWARDED_PROTO'])) {
    $scheme = $_SERVER['HTTP_X_FORWARDED_PROTO'];
} else {
    $scheme = 'http';
}

$host = $_SERVER['HTTP_HOST']
    ?? $_SERVER['SERVER_NAME']
    ?? $_SERVER['HOSTNAME']
    ?? 'localhost';

define('RPMRDEF_VERSION',         '1.a.6');
define('RPMRDEF_DB_VERSION',      '5');
define('RPMRDEF_PLUGIN_FILE',     __FILE__);
define('RPMRDEF_PLUGIN_DIR',      plugin_dir_path(__FILE__));
define('RPMRDEF_PLUGIN_URL',      plugin_dir_url(__FILE__));
define('RPMRDEF_TABLE_IPCONTROL', 'rpmrdef_ipcontrol');
define('RPMRDEF_TABLE_LOGS',      'rpmrdef_denial_logs');
define('RPMRDEF_TABLE_LOGR',      'rpmrdef_log_reg');
define('RPMRDEF_CAP_XMLRPC',      'rpmrdef_cap_xml');
define('RPMRDEF_TABLE_BFORCE',    'rpmrdef_bforce');
define('RPMRDEF_TABLE_BATCHLOG',  'rpmrdef_batch_logs');

/** Migrate persisted names from earlier releases before reading plugin settings. */
function rpmrdef_migrate_legacy_prefixes(): void {
    global $wpdb;

    $legacy_options = $wpdb->get_col(
        $wpdb->prepare(
            "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s",
            $wpdb->esc_like('mrdef_') . '%'
        )
    );

    foreach ((array) $legacy_options as $old_name) {
        $new_name = 'rpm' . $old_name;
        if (get_option($new_name, null) === null) {
            update_option($new_name, get_option($old_name), false);
        }
        delete_option($old_name);
    }

    $table_suffixes = [
        'ipcontrol', 'denial_logs', 'log_reg', 'cap_xml', 'bforce',
        'batch_logs', 'links', 'ip_geo_cache',
    ];

    foreach ($table_suffixes as $suffix) {
        $old_table = $wpdb->prefix . 'mrdef_' . $suffix;
        $new_table = $wpdb->prefix . 'rpmrdef_' . $suffix;
        $old_found = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($old_table)));
        $new_found = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($new_table)));

        if ($old_found === $old_table && $new_found !== $new_table) {
            $wpdb->query("RENAME TABLE `{$old_table}` TO `{$new_table}`");
        }
    }
}

rpmrdef_migrate_legacy_prefixes();


define(
    'RPMRDEF_SQL_DATA_MONTH',
    "`data` >= DATE_FORMAT(CURDATE(), '%Y-%m-01')
     AND `data` < DATE_ADD(DATE_FORMAT(CURDATE(), '%Y-%m-01'), INTERVAL 1 MONTH)"
);

$tchat_id = get_option('rpmrdef_telegram_chat_id');

// Canais do Telegram gerenciados pelo bot.
define('RPMRDEF_CHANNEL_ALERTAS',  $tchat_id);
define('RPMRDEF_CHANNEL_NOTICIAS', $tchat_id);

define(
    'RPMRDEF_ACCESS_CURL',
    'RPMRDEF/' . RPMRDEF_VERSION . ' (+WordPress:' . $scheme . '://' . $host . ')'
);


/**
 * Carrega automaticamente arquivos de funções do plugin
 * com base no prefixo definido.
 */

/**
 * Arquivos principais.
 */

require_once RPMRDEF_PLUGIN_DIR . 'includes/add_actions.php';
require_once RPMRDEF_PLUGIN_DIR . 'includes/add_shortcodes.php';

if (is_readable(RPMRDEF_PLUGIN_DIR . 'vendor/autoload.php')) {
    require_once RPMRDEF_PLUGIN_DIR . 'vendor/autoload.php';
}


/**
 * Carrega páginas.
 */

$files = glob(RPMRDEF_PLUGIN_DIR . 'pages/page_*.php');

if ($files) {

    sort($files, SORT_NATURAL);

    foreach ($files as $file) {

        if (is_readable($file)) {
            require_once $file;
        }
    }
}


/**
 * Administração.
 */

require_once RPMRDEF_PLUGIN_DIR . 'includes/admin/access-control.php';
require_once RPMRDEF_PLUGIN_DIR . 'includes/admin/bforce.php';
require_once RPMRDEF_PLUGIN_DIR . 'includes/admin/settings.php';
require_once RPMRDEF_PLUGIN_DIR . 'includes/admin/twofactor.php'; 
require_once RPMRDEF_PLUGIN_DIR . 'includes/admin/telegram-profile.php';
require_once RPMRDEF_PLUGIN_DIR . 'includes/admin/block-pages.php';

$prefix = 'rpmrdef_';
$dir    = RPMRDEF_PLUGIN_DIR . 'functions/';

if (is_dir($dir)) {

    $files = scandir($dir);

    if ($files) {

        foreach ($files as $file) {

            if ($file === '.' || $file === '..') {
                continue;
            }

            if (pathinfo($file, PATHINFO_EXTENSION) !== 'php') {
                continue;
            }

            if (strpos($file, $prefix) !== 0) {
                continue;
            }

            $path = $dir . $file;

            if (is_readable($path)) {
                require_once $path;
            }
        }
    }
}

register_activation_hook(RPMRDEF_PLUGIN_FILE, function () {

    rpmrdef_db_maybe_create_tables();
    global $wpdb;
    $batch_table = $wpdb->prefix . RPMRDEF_TABLE_BATCHLOG;
    $table_found = $wpdb->get_var(
        $wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($batch_table))
    );
    if ($table_found === $batch_table) {
        update_option('rpmrdef_db_version', RPMRDEF_DB_VERSION, false);
    }

    add_option('rpmrdef_enabled', 0);
    add_option('rpmrdef_allow_residential_only', 0);

    add_option('rpmrdef_abuseipdb_token', '');
    add_option('rpmrdef_abuseipdb_num_reputation', 70);

    add_option('rpmrdef_api_geo_tkn', '');

    add_option('rpmrdef_block_admin_ajax', 0);
    add_option('rpmrdef_block_wp_admin', 0);

    add_option('rpmrdef_block_mode_level', '');

    add_option('rpmrdef_bruteforce_threshold', 3);
    add_option('rpmrdef_bruteforce_window', 300);

    add_option('rpmrdef_dashboard_chart_days', 30);

    add_option('rpmrdef_enable_heuristics', 0);
    add_option('rpmrdef_enable_httponly', 0);
    add_option('rpmrdef_enable_useragent_filter', 0);

    add_option('rpmrdef_heuristic_level', '');

    add_option('rpmrdef_limit_user_agent_name', 32);
    add_option('rpmrdef_limit_log_dashboard', 5);

    add_option('rpmrdef_penalty_base_minutes', 30);

    add_option('rpmrdef_proxycheck_key', '');

    add_option('rpmrdef_reputation_enabled', 0);

    add_option('rpmrdef_telegram_chat_id', '');
    add_option('rpmrdef_telegram_token', '');

    /**
     * 2FA
     */
    add_option('rpmrdef_2fa_enabled', 0);
    add_option('rpmrdef_2fa_telegram_chat_id', '');
    add_option('rpmrdef_2fa_telegram_token', '');

    add_option('rpmrdef_textarea_message', '');
    add_option('rpmrdef_block_message', 'Acesso negado. Este endereço IP não está autorizado.');
    add_option('rpmrdef_telegram_message_template', "❌ {type}\n{message}\nIP: {ip}\nMotivo: {reason}\nURL: {url}\nData: {date}");
    add_option('rpmrdef_country_gate_enabled', 1);

    add_option('rpmrdef_register_log_level', '');
    add_option('rpmrdef_residential_access', '');

    add_option('rpmrdef_vpn_proxy_block_enabled', 0);

    add_option('rpmrdef_webhook_enabled', 0);
});

// Create or upgrade plugin tables on existing installations after updates.
add_action('plugins_loaded', function () {
    if ((string) get_option('rpmrdef_db_version', '') === RPMRDEF_DB_VERSION) {
        return;
    }

    rpmrdef_db_maybe_create_tables();

    global $wpdb;
    $batch_table = $wpdb->prefix . RPMRDEF_TABLE_BATCHLOG;
    $table_found = $wpdb->get_var(
        $wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($batch_table))
    );

    if ($table_found === $batch_table) {
        update_option('rpmrdef_db_version', RPMRDEF_DB_VERSION, false);
    }
}, 5);

// Keep request capture active even when firewall enforcement is disabled.
add_action('init', 'rpmrdef_cap_rqs_batch', 0);

/**
 * Proteções principais.
 */

add_action('init', function () {

    if (!(int) get_option('rpmrdef_enabled', 0)) {
        return;
    }

    rpmrdef_cap_rqs_xmlrpc();

    /**
     * Bypass do firewall para webhook Telegram.
     */

    if (
        function_exists('rpmrdef_is_telegram_webhook_request')
        && rpmrdef_is_telegram_webhook_request()
    ) {
        return;
    }


    /**
     * Obtém IP.
     */

    $ip = rpmrdef_get_client_ip();

    if (!$ip) {
        exit;
    }


    /**
     * Whitelist.
     */

    if (rpmrdef_is_listed($ip, 'white', 'não')) {
        return;
    }


    /**
     * Blacklist.
     */

    if (rpmrdef_is_listed($ip, 'black', 'sim')) {

        rpmrdef_die_blocked(
            $ip,
            'Sem Acesso a Página.',
            false,
            null,
            true
        );
    }


    /**
     * Registra acesso.
     */

    $req_url = $_SERVER['REQUEST_URI'] ?? '';
    if (strpos($req_url, 'wp-login.php') === false) {
        rpmrdef_db_set_logreg();
    }

    if ($req_url === '') {
        exit;
    }


    $usr_agn = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $is_login_request = strpos($req_url, 'wp-login.php') !== false;


    /**
     * Lista branca de páginas.
     */

    if (rpmrdef_page_listed($req_url, 'white')) {
        return;
    }


    /**
     * Lista negra de páginas.
     */

    if (rpmrdef_page_listed($req_url, 'black')) {

        rpmrdef_die_blocked(
            $ip,
            'Acesso a Página Negada.',
            true
        );
    }


    /**
     * Bloqueio do wp-login.
     */

    /**
     * HttpOnly.
     */

    if (
        strpos($req_url, 'wp-login.php') !== false
        && get_option('rpmrdef_enable_httponly', 1)
    ) {

        rpmrdef_harden_session_before_login();
    }


    /**
     * Reputação AbuseIPDB.
     */

    if (
        !$is_login_request &&
        !rpmrdef_is_listed($ip, 'white', 'não')
        && (int) get_option(
            'rpmrdef_abuseipdb_register_reputation',
            ''
        ) === 1
    ) {

        global $wpdb;

        $abuseip = rpmrdef_check_abuse_api();

        $reputation =
            $abuseip['data']['abuseConfidenceScore']
            ?? 0;

        if (
            (int) get_option(
                'rpmrdef_abuseipdb_min_reputation',
                ''
            ) <= $reputation
        ) {

            $table =
                $wpdb->prefix . RPMRDEF_TABLE_IPCONTROL;

            $ipcon = [
                'ip'         => sanitize_text_field($ip),
                'isblock'    => 'sim',
                'range'      => '0',
                'reputation' => $reputation,
                'data'       => current_time('mysql'),
                'list'       => 'black',
            ];

            $strng = [
                '%s',
                '%s',
                '%s',
                '%s',
                '%s',
                '%s',
            ];

            $reputation_inserted = $wpdb->insert(
                $table,
                $ipcon,
                $strng
            );

            if ($reputation_inserted) {
                rpmrdef_notify_if_severe(
                    $ip,
                    'IP identificado pelo AbuseIPDB.',
                    null,
                    [],
                    ['{abuseConfidenceScore}' => (string) $reputation]
                );
            }
        }
    }


    /**
     * Hard mode.
     */

    if (
        !$is_login_request &&
        !rpmrdef_is_listed($ip, 'white', 'não')
        && get_option(
            'rpmrdef_block_mode_level',
            ''
        ) === 'hard'
    ) {

        exit;
    }


    /**
     * User Agent.
     */

    if (
        !$is_login_request &&
        strlen($usr_agn)
        < (int) get_option(
            'rpmrdef_limit_user_agent_name',
            ''
        )
    ) {

        rpmrdef_die_blocked(
            $ip,
            'User Agent com ' .
            strlen($usr_agn) .
            ' caracteres, minimo exigido é: ' .
            (int) get_option(
                'rpmrdef_limit_user_agent_name',
                ''
            ) .
            ".\nUA: " .
            $usr_agn .
            "\nURI: " .
            $req_url
        );
    }


    /**
     * Admin / AJAX.
     */

    if (is_admin() || wp_doing_ajax()) {

        rpmrdef_check_request_and_block_if_needed($ip);
    }
}, 1);


/**
 * Proteção admin-ajax.
 */ 

add_action('admin_init', function () {

    if (!(int) get_option('rpmrdef_enabled', 0)) {
        return;
    }

    $ip = rpmrdef_get_client_ip();

    if (!$ip) {
        exit;
    }

    if (get_option('rpmrdef_enable_httponly', 1)) {

        rpmrdef_harden_session_before_login();
    }

    if (
        get_option('rpmrdef_block_admin_ajax', 1)
        && wp_doing_ajax()
    ) {

        rpmrdef_check_request_and_block_if_needed($ip);
    }
}, 1);

