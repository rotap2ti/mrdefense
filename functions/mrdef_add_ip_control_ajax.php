<?php 
// functions/mrdef_add_ip_control_ajax.php
if (!defined('ABSPATH')) { exit; }

function mrdef_add_ip_control_ajax() {

    if (!current_user_can('manage_options')) {
        wp_send_json_error('Permissão negada', 403);
    }

    if (
        !isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'mrdef_ipcontrol_add_id_nonce')
    ) {
        wp_send_json_error('Nonce inválido', 403);
    }
    
    $ip = isset($_POST['ip']) ? trim(sanitize_text_field(wp_unslash($_POST['ip']))) : '';

    $list = isset($_POST['list']) ? sanitize_text_field($_POST['list']) : '';

    if ($ip === '' || !in_array($list, ['white', 'black'], true)) {
        wp_send_json_error('Dados inválidos', 400);
    }

    $isblock = ($list === 'black') ? 'sim' : 'não';

    $rang = mrdef_is_valid_ips($ip);
    if ($rang === 'range' || $rang === 'cidr') $range = 1;
    elseif ($rang === 'ip') $range = 0;
    else wp_send_json_error('IP, range ou CIDR inválido', 400);

    if (mrdef_db_add_ip($ip, $list, $isblock, $range)) {
        wp_send_json_success('IP adicionado com sucesso');
    }

    wp_send_json_error('Erro ao salvar no banco');
}
