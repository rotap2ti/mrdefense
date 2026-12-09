<?php
// mr-defense.php
/*
 *
 * @wordpress-plugin
 * Plugin Name:       Mr Defense
 * Plugin URI:        https://github.com/rotap2ti/mrdefense
 * Author URI:        https://rotaparalela.com.br/
 * Tags:              Security, Firewall, Activity log
 * Description:       Firewall L7 para controle de acesso ao wp-admin, admin-ajax e endpoints críticos via IP, reputação e heurística.
 * Version:           1.0.2
 * Stable tag:        1.0.2
 * Tested up to:      6.9
 * Author:            Rota Paralela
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

define('MRDEF_VERSION',         '1.a.6');
define('MRDEF_DB_VERSION',      '5');
define('MRDEF_PLUGIN_FILE',     __FILE__);
define('MRDEF_PLUGIN_DIR',      plugin_dir_path(__FILE__));
define('MRDEF_PLUGIN_URL',      plugin_dir_url(__FILE__));
define('MRDEF_TABLE_IPCONTROL', 'mrdef_ipcontrol');
define('MRDEF_TABLE_LOGS',      'mrdef_denial_logs');
define('MRDEF_TABLE_LOGR',      'mrdef_log_reg');
define('MRDEF_CAP_XMLRPC',      'mrdef_cap_xml');
define('MRDEF_TABLE_BFORCE',    'mrdef_bforce');
define('MRDEF_TABLE_BATCHLOG',  'mrdef_batch_logs');


define(
    'MRDEF_SQL_DATA_MONTH',
    "`data` >= DATE_FORMAT(CURDATE(), '%Y-%m-01')
     AND `data` < DATE_ADD(DATE_FORMAT(CURDATE(), '%Y-%m-01'), INTERVAL 1 MONTH)"
);

$tchat_id = get_option('mrdef_telegram_chat_id');

// Canais do Telegram gerenciados pelo bot.
define('MRDEF_CHANNEL_ALERTAS',  $tchat_id);
define('MRDEF_CHANNEL_NOTICIAS', $tchat_id);

define(
    'MRDEF_ACCESS_CURL',
    'MRDEF/' . MRDEF_VERSION . ' (+WordPress:' . $scheme . '://' . $host . ')'
);


/**
 * Carrega automaticamente arquivos de funções do plugin
 * com base no prefixo definido.
 */

/**
 * Arquivos principais.
 */

require_once MRDEF_PLUGIN_DIR . 'includes/add_actions.php';
require_once MRDEF_PLUGIN_DIR . 'includes/add_shortcodes.php';

if (is_readable(MRDEF_PLUGIN_DIR . 'vendor/autoload.php')) {
    require_once MRDEF_PLUGIN_DIR . 'vendor/autoload.php';
}


/**
 * Carrega páginas.
 */

$files = glob(MRDEF_PLUGIN_DIR . 'pages/page_*.php');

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

require_once MRDEF_PLUGIN_DIR . 'includes/admin/access-control.php';
require_once MRDEF_PLUGIN_DIR . 'includes/admin/bforce.php';
require_once MRDEF_PLUGIN_DIR . 'includes/admin/settings.php';
require_once MRDEF_PLUGIN_DIR . 'includes/admin/twofactor.php'; 
require_once MRDEF_PLUGIN_DIR . 'includes/admin/telegram-profile.php';
require_once MRDEF_PLUGIN_DIR . 'includes/admin/block-pages.php';

$prefix = 'mrdef_';
$dir    = MRDEF_PLUGIN_DIR . 'functions/';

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

register_activation_hook(MRDEF_PLUGIN_FILE, function () {

    mrdef_db_maybe_create_tables();
    global $wpdb;
    $batch_table = $wpdb->prefix . MRDEF_TABLE_BATCHLOG;
    $table_found = $wpdb->get_var(
        $wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($batch_table))
    );
    if ($table_found === $batch_table) {
        update_option('mrdef_db_version', MRDEF_DB_VERSION, false);
    }

    add_option('mrdef_enabled', 0);
    add_option('mrdef_allow_residential_only', 0);

    add_option('mrdef_abuseipdb_token', '');
    add_option('mrdef_abuseipdb_num_reputation', 70);

    add_option('mrdef_api_geo_tkn', '');

    add_option('mrdef_block_admin_ajax', 0);
    add_option('mrdef_block_wp_admin', 0);

    add_option('mrdef_block_mode_level', '');

    add_option('mrdef_bruteforce_threshold', 3);
    add_option('mrdef_bruteforce_window', 300);

    add_option('mrdef_dashboard_chart_days', 30);

    add_option('mrdef_enable_heuristics', 0);
    add_option('mrdef_enable_httponly', 0);
    add_option('mrdef_enable_useragent_filter', 0);

    add_option('mrdef_heuristic_level', '');

    add_option('mrdef_limit_user_agent_name', 32);
    add_option('mrdef_limit_log_dashboard', 5);

    add_option('mrdef_penalty_base_minutes', 30);

    add_option('mrdef_proxycheck_key', '');

    add_option('mrdef_reputation_enabled', 0);

    add_option('mrdef_telegram_chat_id', '');
    add_option('mrdef_telegram_token', '');

    /**
     * 2FA
     */
    add_option('mrdef_2fa_enabled', 0);
    add_option('mrdef_2fa_telegram_chat_id', '');
    add_option('mrdef_2fa_telegram_token', '');

    add_option('mrdef_textarea_message', '');
    add_option('mrdef_block_message', 'Acesso negado. Este endereço IP não está autorizado.');
    add_option('mrdef_telegram_message_template', "❌ {type}\n{message}\nIP: {ip}\nMotivo: {reason}\nURL: {url}\nData: {date}");
    add_option('mrdef_country_gate_enabled', 1);

    add_option('mrdef_register_log_level', '');
    add_option('mrdef_residential_access', '');

    add_option('mrdef_vpn_proxy_block_enabled', 0);

    add_option('mrdef_webhook_enabled', 0);
});

// Create or upgrade plugin tables on existing installations after updates.
add_action('plugins_loaded', function () {
    if ((string) get_option('mrdef_db_version', '') === MRDEF_DB_VERSION) {
        return;
    }

    mrdef_db_maybe_create_tables();

    global $wpdb;
    $batch_table = $wpdb->prefix . MRDEF_TABLE_BATCHLOG;
    $table_found = $wpdb->get_var(
        $wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($batch_table))
    );

    if ($table_found === $batch_table) {
        update_option('mrdef_db_version', MRDEF_DB_VERSION, false);
    }
}, 5);

// Keep request capture active even when firewall enforcement is disabled.
add_action('init', 'mrdef_cap_rqs_batch', 0);

/**
 * Proteções principais.
 */

add_action('init', function () {

    if (!(int) get_option('mrdef_enabled', 0)) {
        return;
    }

    mrdef_cap_rqs_xmlrpc();

    /**
     * Bypass do firewall para webhook Telegram.
     */

    if (
        function_exists('mrdef_is_telegram_webhook_request')
        && mrdef_is_telegram_webhook_request()
    ) {
        return;
    }


    /**
     * Obtém IP.
     */

    $ip = mrdef_get_client_ip();

    if (!$ip) {
        exit;
    }


    /**
     * Whitelist.
     */

    if (mrdef_is_listed($ip, 'white', 'não')) {
        return;
    }


    /**
     * Blacklist.
     */

    if (mrdef_is_listed($ip, 'black', 'sim')) {

        mrdef_die_blocked(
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
        mrdef_db_set_logreg();
    }

    if ($req_url === '') {
        exit;
    }


    $usr_agn = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $is_login_request = strpos($req_url, 'wp-login.php') !== false;


    /**
     * Lista branca de páginas.
     */

    if (mrdef_page_listed($req_url, 'white')) {
        return;
    }


    /**
     * Lista negra de páginas.
     */

    if (mrdef_page_listed($req_url, 'black')) {

        mrdef_die_blocked(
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
        && get_option('mrdef_enable_httponly', 1)
    ) {

        mrdef_harden_session_before_login();
    }


    /**
     * Reputação AbuseIPDB.
     */

    if (
        !$is_login_request &&
        !mrdef_is_listed($ip, 'white', 'não')
        && (int) get_option(
            'mrdef_abuseipdb_register_reputation',
            ''
        ) === 1
    ) {

        global $wpdb;

        $abuseip = mrdef_check_abuse_api();

        $reputation =
            $abuseip['data']['abuseConfidenceScore']
            ?? 0;

        if (
            (int) get_option(
                'mrdef_abuseipdb_min_reputation',
                ''
            ) <= $reputation
        ) {

            $table =
                $wpdb->prefix . MRDEF_TABLE_IPCONTROL;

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
                mrdef_notify_if_severe(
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
        !mrdef_is_listed($ip, 'white', 'não')
        && get_option(
            'mrdef_block_mode_level',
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
            'mrdef_limit_user_agent_name',
            ''
        )
    ) {

        mrdef_die_blocked(
            $ip,
            'User Agent com ' .
            strlen($usr_agn) .
            ' caracteres, minimo exigido é: ' .
            (int) get_option(
                'mrdef_limit_user_agent_name',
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

        mrdef_check_request_and_block_if_needed($ip);
    }
}, 1);


/**
 * Proteção admin-ajax.
 */ 

add_action('admin_init', function () {

    if (!(int) get_option('mrdef_enabled', 0)) {
        return;
    }

    $ip = mrdef_get_client_ip();

    if (!$ip) {
        exit;
    }

    if (get_option('mrdef_enable_httponly', 1)) {

        mrdef_harden_session_before_login();
    }

    if (
        get_option('mrdef_block_admin_ajax', 1)
        && wp_doing_ajax()
    ) {

        mrdef_check_request_and_block_if_needed($ip);
    }
}, 1);

