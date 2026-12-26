<?php
// includes/admin/add_actions.php
if (!defined('ABSPATH')) { exit; }

add_action('admin_menu', function () {
    $cap = 'manage_options';
    $slug = 'mr-defense';

    add_menu_page( 'Mr Defense', 'Mr Defense',                                                      $cap, $slug,    'rpmrdef_render_dashboard', 'dashicons-shield', 65 );
    add_submenu_page($slug, 'Dashboard',                        'Dashboard',                        $cap, $slug,                    'rpmrdef_render_dashboard');
    add_submenu_page($slug, 'Controle de Acesso',               'Controle de Acesso',               $cap, 'mrdef-access-control',   'rpmrdef_render_access_control');
    add_submenu_page($slug, 'Logs',                              'Logs',                             $cap, 'mrdef-log-group',        'rpmrdef_render_logs_hub');
    // Configurações é posicionada depois de Suporte no ajuste final do menu.
    add_submenu_page($slug, 'Mensagens',                         'Mensagens',                         $cap, 'mrdef-messages',         'rpmrdef_render_messages');
    add_submenu_page($slug, 'Páginas de bloqueio',               'Páginas de bloqueio',               $cap, 'mrdef-block-pages',      'rpmrdef_render_block_pages_admin');
    add_submenu_page($slug, 'IPs do .htaccess',                   'IPs do .htaccess',                  $cap, 'mrdef-htaccess-ips',      'rpmrdef_render_htaccess_ips');

    // Registra os relatórios como páginas administrativas sem exibi-los no menu.
    add_submenu_page($slug, 'Detalhes e Monitoramento', 'Detalhes e Monitoramento', $cap, 'mrdef-logs', 'rpmrdef_render_logs');
    add_submenu_page($slug, 'Ataques Batch REST', 'Ataques Batch REST', $cap, 'mr-defense-batch', 'rpmrdef_render_batch_logs');
    add_submenu_page($slug, 'Ataques de Força Bruta', 'Ataques de Força Bruta', $cap, 'mrdef-bforce', 'rpmrdef_render_bforce');
    add_submenu_page($slug, 'Ataques XML RPC', 'Ataques XML RPC', $cap, 'mrdef-xmlrpc', 'rpmrdef_render_lxml');

    global $submenu;
    $hidden_report_pages = ['mrdef-logs', 'mr-defense-batch', 'mrdef-bforce', 'mrdef-xmlrpc'];
    foreach ($submenu[$slug] as &$submenu_item) {
        if (in_array($submenu_item[2], $hidden_report_pages, true)) {
            $submenu_item[4] = 'mrdef-log-report-hidden';
        }
    }
    unset($submenu_item);

    // Suporte é registrado em outro callback de admin_menu. O callback final
    // abaixo ajusta a ordem depois que todos os itens estiverem registrados.
    add_submenu_page(
        $slug,
        'Configurações',
        'Configurações',
        $cap,
        'mrdef-settings',
        'rpmrdef_render_settings'
    );
});

add_action('admin_menu', function () {
    global $submenu;
    $slug = 'mr-defense';
    if (empty($submenu[$slug]) || !is_array($submenu[$slug])) {
        return;
    }
    $items = $submenu[$slug];
    $by_slug = [];
    foreach ($items as $item) {
        $by_slug[$item[2]] = $item;
    }
    $ordered_slugs = ['mr-defense', 'mrdef-access-control', 'mrdef-log-group', 'mrdef-messages', 'mrdef-block-pages', 'mrdef-htaccess-ips', 'mrdef-support', 'mrdef-settings'];
    $ordered = [];
    foreach ($ordered_slugs as $item_slug) {
        if (isset($by_slug[$item_slug])) {
            $ordered[] = $by_slug[$item_slug];
            unset($by_slug[$item_slug]);
        }
    }
    $submenu[$slug] = array_merge($ordered, array_values($by_slug));
}, 99);

/**
 * Administração / AJAX.
 */

add_action('admin_menu', 'rpmrdef_register_support_page');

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
        RPMRDEF_PLUGIN_URL . 'assets/css/admin.css',
        [],
<<<<<<< HEAD
        (is_file(MRDEF_PLUGIN_DIR . 'assets/css/admin.css') ? (string) filemtime(MRDEF_PLUGIN_DIR . 'assets/css/admin.css') : MRDEF_VERSION)
=======
        RPMRDEF_VERSION
>>>>>>> 93ca8b4 (Ajuste de js)
    );

    wp_enqueue_style(
        'mrdef-card',
        RPMRDEF_PLUGIN_URL . 'assets/css/mrdef-card.css',
        ['mrdef-admincss'],
        RPMRDEF_VERSION
    );

    wp_enqueue_style(
        'mrdef-bootstrap.min',
        RPMRDEF_PLUGIN_URL . 'assets/css/externo_bootstrap.min.css',
        [],
        '5.3.8',
        'all'
    );

    wp_enqueue_script(
        'mrdef-dashboard',
        RPMRDEF_PLUGIN_URL . 'assets/js/admin.js',
        [],
        RPMRDEF_VERSION,
        true
    );

    wp_localize_script(
        'mrdef-dashboard',
        'mrdefVars',
        [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce'   => wp_create_nonce('rpmrdef_delete_ip'),
        ]
    );
});

/**
 * Processa o envio do código. Roda em login_init — o hook mais cedo possível
 * dentro de wp-login.php, antes até da normalização de $action — e só age
 * quando o POST realmente traz rpmrdef_2fa_code. Isso desacopla totalmente
 * a validação do código do roteamento por action/switch do WordPress:
 * não tem como isso "cair" no formulário padrão de usuário/senha.
 */
 
add_action('login_init', 'rpmrdef_2fa_handle_code_submission', 1);

add_action('rest_api_init', function () {
    register_rest_route('mrdef/v1', '/telegram-webhook', [
        'methods'             => 'POST',
        'callback'            => 'rpmrdef_telegram_webhook_handle',
        'permission_callback' => 'rpmrdef_telegram_webhook_permission',
    ]);
});

add_action('wp_ajax_rpmrdef_delete_link_ajax', 'rpmrdef_delete_link_ajax');

add_action('wp_ajax_rpmrdef_register_webhook', 'rpmrdef_ajax_register_webhook' );

add_action('wp_ajax_rpmrdef_soft_delete', function () {

    check_ajax_referer('rpmrdef_bforce_nonce', 'nonce');

    global $wpdb;
    $table = $wpdb->prefix . RPMRDEF_TABLE_BFORCE;
    $id = absint($_POST['id']);
    $updated = $wpdb->delete( $table, ['id' => $id], ['%s'] );
    if ($updated === false) { wp_send_json_error('Erro ao excluir'); }
    wp_send_json_success();

});

add_action('wp_ajax_rpmrdef_view_log', function () {

    check_ajax_referer('rpmrdef_bforce_nonce', 'nonce');

    global $wpdb;
    $table = $wpdb->prefix . RPMRDEF_TABLE_BFORCE;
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

add_action('wp_ajax_rpmrdef_batch_view_log', 'rpmrdef_ajax_batch_view_log');

add_action('wp_ajax_rpmrdef_add_ip_control_ajax', 'rpmrdef_add_ip_control_ajax' );

add_action('wp_ajax_rpmrdef_add_my_ip_ajax', 'rpmrdef_add_my_ip_ajax' );

add_action('wp_ajax_rpmrdef_delete_ip_ajax', 'rpmrdef_ajax_delete_ip' );

add_action('wp_ajax_rpmrdef_test_telegram', 'rpmrdef_ajax_test_telegram' );

add_action('wp_ajax_rpmrdef_test_abuseip', 'rpmrdef_ajax_test_abuseip' );

add_action('wp_ajax_rpmrdef_test_ipgeo', 'rpmrdef_ajax_test_ipgeo' );

add_action('wp_ajax_rpmrdef_store_features', 'rpmrdef_ajax_store_features' );


/**
 * Login falhou.
 */

add_action('wp_login_failed', 'rpmrdef_notify_whitelist_login_failure', 10, 1 );

/*

add_action('wp_ajax_rpmrdef_view_log', function () {

    check_ajax_referer('rpmrdef_bforce_nonce', 'nonce');

    global $wpdb;
    $table = $wpdb->prefix . RPMRDEF_TABLE_BFORCE;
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

add_action('wp_ajax_rpmrdef_soft_delete', function () {

    check_ajax_referer('rpmrdef_bforce_nonce', 'nonce');
    
    global $wpdb;
    $table = $wpdb->prefix . RPMRDEF_TABLE_BFORCE;
    $id = absint($_POST['id']);
    $updated = $wpdb->delete( $table, ['id' => $id], ['%s'] );
    if ($updated === false) { wp_send_json_error('Erro ao excluir'); }
    wp_send_json_success();

});


add_action('rest_api_init', function () {

// --- Endpoint que recebe os updates do Telegram --------------------------

    register_rest_route('mrdef/v1', '/telegram-webhook', [
        'methods'             => 'POST',
        'callback'            => 'rpmrdef_telegram_webhook_handle',
        'permission_callback' => 'rpmrdef_telegram_webhook_permission',
    ]);
});
*/
// --- Botão "Ativar Bot" na página de configurações ------------------------
