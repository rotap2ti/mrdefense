<?php 
// functions/rpmrdef_db_delete_ip_ajax.php
if (!defined('ABSPATH')) { exit; }

function rpmrdef_db_delete_ip_ajax() {
    if (!current_user_can('manage_options')) { wp_send_json_error('Permissão negada'); }
    if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'rpmrdef_delete_ip')) { wp_send_json_error('Nonce inválido'); }
    $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
    if ($id <= 0) { wp_send_json_error('ID inválido'); }
    $deleted = rpmrdef_db_delete_ip($id);
    if ($deleted) { wp_send_json_success(); } else { wp_send_json_error('Falha ao deletar no banco'); }
}
