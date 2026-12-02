<?php

if (!defined('ABSPATH')) { exit; }

/**
 * Handler AJAX de remoção de link — espelha o mrdef_delete_ip_ajax existente.
 * Registre com:
 *   add_action('wp_ajax_mrdef_delete_link_ajax', 'mrdef_delete_link_ajax');
 */
function mrdef_delete_link_ajax(): void
{
    if (!current_user_can('manage_options')) {
        wp_send_json_error('Sem permissão.');
    }

    check_ajax_referer('mrdef_db_delete_link', 'nonce');

    $id = isset($_POST['id']) ? absint($_POST['id']) : 0;

    if ($id <= 0) {
        wp_send_json_error('ID inválido.');
    }

    if (mrdef_db_delete_link($id)) {
        wp_send_json_success();
    } else {
        wp_send_json_error('Erro ao remover.');
    }
}
