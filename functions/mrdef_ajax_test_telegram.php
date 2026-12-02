<?php 
// functions/mrdef_ajax_test_telegram.php
if (!defined('ABSPATH')) { exit; }

function mrdef_ajax_test_telegram() {

    if ( ! current_user_can('manage_options') ) {
        wp_send_json_error();
    }

    $result = mrdef_notify_if_severe(
        '127.0.0.1',
        'Teste manual',
        'test',
        [
            'token'   => $_POST['api'],
            'chat_id' => $_POST['chd'],
        ]
    );

    wp_send_json($result);
}
