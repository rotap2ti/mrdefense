<?php
// includes/admin/menu.php
if (!defined('ABSPATH')) { exit; }
/*
add_action('admin_menu', function () {
    $cap = 'manage_options';
    $slug = 'mr-defense';

    add_menu_page( 'Mr Defense', 'Mr Defense', $cap, $slug, 'rpmrdef_render_dashboard', 'dashicons-shield', 65 );
    add_submenu_page($slug, 'Dashboard', 'Dashboard', $cap, $slug,                                                              'rpmrdef_render_dashboard');
    add_submenu_page($slug, 'Controle de Acesso', 'Controle de Acesso', $cap, 'mrdef-access-control',                           'rpmrdef_render_access_control');
    add_submenu_page($slug, '(Logs) Detalhes e Monitoramento', '(Logs) Detalhes e Monitoramento', $cap, 'mrdef-logs',           'rpmrdef_render_logs');
    add_submenu_page($slug, '(Logs) Brute Force', '(Logs) Ataques de Força Bruta', $cap, 'mrdef-bforce',                        'rpmrdef_render_bforce');
    add_submenu_page($slug, 'Configurações', 'Configurações', $cap, 'mrdef-settings',                                           'rpmrdef_render_settings');
});
*/
