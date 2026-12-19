<?php 
// functions/rpmrdef_add_my_ip_ajax.php
if (!defined('ABSPATH')) { exit; }

function rpmrdef_add_my_ip_ajax() {

    if (!current_user_can('manage_options')) {
        wp_send_json_error('Permissão negada', 403);
    }

    if (
        !isset($_POST['nonce']) ||
        !wp_verify_nonce($_POST['nonce'], 'rpmrdef_add_my_ip_nonce')
    ) {
        wp_send_json_error('Nonce inválido', 403);
    }

    $ip = isset($_POST['ip']) ? sanitize_text_field($_POST['ip']) : '';

    if (!$ip || !filter_var($ip, FILTER_VALIDATE_IP)) {
        wp_send_json_error('IP inválido');
    }

    // Exemplo de gravação (ajuste para sua função real)
    $saved = rpmrdef_db_add_ip($ip, 'white', 'não', '0');

    if (!$saved) {
        wp_send_json_error('Falha ao adicionar IP na whitelist');
    }

    wp_send_json_success([
        'message' => 'Seu IP foi adicionado à whitelist com sucesso.'
    ]);
}
