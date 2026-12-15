<?php
// includes/admin/add_actions.php
if (!defined('ABSPATH')) { exit; }

add_action('admin_menu', function () {
    $cap = 'manage_options';
    $slug = 'mr-defense';

    add_menu_page( 'Mr Defense', 'Mr Defense',                                                      $cap, $slug,    'mrdef_render_dashboard', 'dashicons-shield', 65 );
    add_submenu_page($slug, 'Dashboard',                        'Dashboard',                        $cap, $slug,                    'mrdef_render_dashboard');
    add_submenu_page($slug, 'Controle de Acesso',               'Controle de Acesso',               $cap, 'mrdef-access-control',   'mrdef_render_access_control');
    add_submenu_page($slug, 'Logs',                              'Logs',                             $cap, 'mrdef-log-group',        'mrdef_render_logs_hub');
    // Configurações é adicionada ao final do menu abaixo.
    add_submenu_page($slug, 'Mensagens',                         'Mensagens',                         $cap, 'mrdef-messages',         'mrdef_render_messages');
    add_submenu_page($slug, 'Páginas de bloqueio',               'Páginas de bloqueio',               $cap, 'mrdef-block-pages',      'mrdef_render_block_pages_admin');
    add_submenu_page($slug, 'Configurações',                    'Configurações',                    $cap, 'mrdef-settings',         'mrdef_render_settings');

    // Registra os relatórios como páginas administrativas sem exibi-los no menu.
    add_submenu_page($slug, 'Detalhes e Monitoramento', 'Detalhes e Monitoramento', $cap, 'mrdef-logs', 'mrdef_render_logs');
    add_submenu_page($slug, 'Ataques Batch REST', 'Ataques Batch REST', $cap, 'mr-defense-batch', 'mrdef_render_batch_logs');
    add_submenu_page($slug, 'Ataques de Força Bruta', 'Ataques de Força Bruta', $cap, 'mrdef-bforce', 'mrdef_render_bforce');
    add_submenu_page($slug, 'Ataques XML RPC', 'Ataques XML RPC', $cap, 'mrdef-xmlrpc', 'mrdef_render_lxml');

    global $submenu;
    $hidden_report_pages = ['mrdef-logs', 'mr-defense-batch', 'mrdef-bforce', 'mrdef-xmlrpc'];
    foreach ($submenu[$slug] as &$submenu_item) {
        if (in_array($submenu_item[2], $hidden_report_pages, true)) {
            $submenu_item[4] = 'mrdef-log-report-hidden';
        }
    }
    unset($submenu_item);
    
});

/**
 * Administração / AJAX.
 */

add_action('admin_menu', 'mrdef_register_support_page');

/**
 * Carrega assets no admin.
 */

add_action('admin_enqueue_scripts', function ($hook) {

    if (
        strpos($hook, 'mr-defense') === false
        && strpos($hook, 'mrdef-block-pages') === false
        && strpos($hook, 'mrdef-log-group') === false
        && $hook !== 'toplevel_page_mr-defense'
    ) {
        return;
    }

    wp_enqueue_style(
        'mrdef-admincss',
        MRDEF_PLUGIN_URL . 'assets/css/admin.css',
        [],
        (is_file(MRDEF_PLUGIN_DIR . 'assets/css/admin.css') ? (string) filemtime(MRDEF_PLUGIN_DIR . 'assets/css/admin.css') : MRDEF_VERSION)
    );

    wp_enqueue_style(
        'mrdef-card',
        MRDEF_PLUGIN_URL . 'assets/css/mrdef-card.css',
        ['mrdef-admincss'],
        MRDEF_VERSION
    );

    wp_enqueue_style(
        'mrdef-bootstrap.min',
        MRDEF_PLUGIN_URL . 'assets/css/externo_bootstrap.min.css',
        [],
        '5.3.8',
        'all'
    );

    wp_enqueue_script(
        'mrdef-global',
        MRDEF_PLUGIN_URL . 'assets/js/dashboard.js',
        [],
        MRDEF_VERSION,
        true
    );

    wp_enqueue_script(
        'mrdef-quixnav',
        MRDEF_PLUGIN_URL . 'assets/js/quixnav-init.js',
        ['mrdef-global'],
        MRDEF_VERSION,
        true
    );

    wp_enqueue_script(
        'mrdef-custom',
        MRDEF_PLUGIN_URL . 'assets/js/custom.min.js',
        ['mrdef-global'],
        MRDEF_VERSION,
        true
    );

    wp_enqueue_script(
        'mrdef-dashboard',
        MRDEF_PLUGIN_URL . 'assets/js/admin.js',
        ['mrdef-global'],
        MRDEF_VERSION,
        true
    );

    wp_localize_script(
        'mrdef-dashboard',
        'mrdefVars',
        [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce'   => wp_create_nonce('mrdef_delete_ip'),
        ]
    );
});

/**
 * Processa o envio do código. Roda em login_init — o hook mais cedo possível
 * dentro de wp-login.php, antes até da normalização de $action — e só age
 * quando o POST realmente traz mrdef_2fa_code. Isso desacopla totalmente
 * a validação do código do roteamento por action/switch do WordPress:
 * não tem como isso "cair" no formulário padrão de usuário/senha.
 */
 
add_action('login_init', 'mrdef_2fa_handle_code_submission', 1);

add_action('rest_api_init', function () {
    register_rest_route('mrdef/v1', '/telegram-webhook', [
        'methods'             => 'POST',
        'callback'            => 'mrdef_telegram_webhook_handle',
        'permission_callback' => 'mrdef_telegram_webhook_permission',
    ]);
});

add_action('wp_ajax_mrdef_delete_link_ajax', 'mrdef_delete_link_ajax');

add_action('wp_ajax_mrdef_register_webhook', 'mrdef_ajax_register_webhook' );

add_action('wp_ajax_mrdef_soft_delete', function () {

    check_ajax_referer('mrdef_bforce_nonce', 'nonce');

    global $wpdb;
    $table = $wpdb->prefix . MRDEF_TABLE_BFORCE;
    $id = absint($_POST['id']);
    $updated = $wpdb->delete( $table, ['id' => $id], ['%s'] );
    if ($updated === false) { wp_send_json_error('Erro ao excluir'); }
    wp_send_json_success();

});

add_action('wp_ajax_mrdef_view_log', function () {

    check_ajax_referer('mrdef_bforce_nonce', 'nonce');

    global $wpdb;
    $table = $wpdb->prefix . MRDEF_TABLE_BFORCE;
    $id = absint($_POST['id']);
    $log = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ) );
    if (!$log) { wp_send_json_error('Registro não encontrado'); }

    ob_start(); ?>
    <table class="table table-bordered">
        <tr><th>IP</th><td><?php echo esc_html($log->ip); ?></td></tr>
        <tr><th>Data</th><td><?php echo esc_html($log->data); ?></td></tr>
        <tr><th>User</th><td><?php echo esc_html($log->log); ?></td></tr>
        <tr><th>Password</th><td><?php echo esc_html($log->pwd); ?></td></tr>
    </table>
    <?php
    wp_send_json_success(ob_get_clean());

});

add_action('wp_ajax_mrdef_batch_view_log', 'mrdef_ajax_batch_view_log');

add_action('wp_ajax_mrdef_add_ip_control_ajax', 'mrdef_add_ip_control_ajax' );

add_action('wp_ajax_mrdef_add_my_ip_ajax', 'mrdef_add_my_ip_ajax' );

add_action('wp_ajax_mrdef_delete_ip_ajax', 'mrdef_ajax_delete_ip' );

add_action('wp_ajax_mrdef_test_telegram', 'mrdef_ajax_test_telegram' );

add_action('wp_ajax_mrdef_test_abuseip', 'mrdef_ajax_test_abuseip' );

add_action('wp_ajax_mrdef_test_ipgeo', 'mrdef_ajax_test_ipgeo' );

add_action('wp_ajax_mrdef_store_features', 'mrdef_ajax_store_features' );


/**
 * Login falhou.
 */

add_action('wp_login_failed', 'mrdef_notify_whitelist_login_failure', 10, 1 );

/*

add_action('wp_ajax_mrdef_view_log', function () {

    check_ajax_referer('mrdef_bforce_nonce', 'nonce');

    global $wpdb;
    $table = $wpdb->prefix . MRDEF_TABLE_BFORCE;
    $id = absint($_POST['id']);
    $log = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ) );
    if (!$log) { wp_send_json_error('Registro não encontrado'); }

    ob_start(); ?>
    <table class="table table-bordered">
        <tr><th>IP</th><td><?php echo esc_html($log->ip); ?></td></tr>
        <tr><th>Data</th><td><?php echo esc_html($log->data); ?></td></tr>
        <tr><th>User</th><td><?php echo esc_html($log->log); ?></td></tr>
        <tr><th>Password</th><td><?php echo esc_html($log->pwd); ?></td></tr>
    </table>
    <?php
    wp_send_json_success(ob_get_clean());

});

add_action('wp_ajax_mrdef_soft_delete', function () {

    check_ajax_referer('mrdef_bforce_nonce', 'nonce');
    
    global $wpdb;
    $table = $wpdb->prefix . MRDEF_TABLE_BFORCE;
    $id = absint($_POST['id']);
    $updated = $wpdb->delete( $table, ['id' => $id], ['%s'] );
    if ($updated === false) { wp_send_json_error('Erro ao excluir'); }
    wp_send_json_success();

});


add_action('rest_api_init', function () {

// --- Endpoint que recebe os updates do Telegram --------------------------

    register_rest_route('mrdef/v1', '/telegram-webhook', [
        'methods'             => 'POST',
        'callback'            => 'mrdef_telegram_webhook_handle',
        'permission_callback' => 'mrdef_telegram_webhook_permission',
    ]);
});
*/
// --- Botão "Ativar Bot" na página de configurações ------------------------
