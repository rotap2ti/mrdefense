<?php 
// functions/rpmrdef_ajax_delete_ip.php
if (!defined('ABSPATH')) { exit; }

function rpmrdef_ajax_delete_ip() {

    if (!current_user_can('manage_options')) {
        wp_send_json_error('Permissão negada');
    }
    
    if (
        !isset($_POST['nonce']) ||
        !wp_verify_nonce($_POST['nonce'], 'rpmrdef_delete_ip')
    ) {
        wp_send_json_error('Nonce inválido');
    }

    $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
    if ($id <= 0) {
        wp_send_json_error('ID inválido');
    }

    $deleted = rpmrdef_db_delete_ip($id);

    if ($deleted) {
        wp_send_json_success(['message' => 'IP removido com sucesso.']);
    }

    wp_send_json_error(['message' => 'Não foi possível remover o IP.']);
}
