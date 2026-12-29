<?php 
// functions/rpmrdef_die_blocked.php
if (!defined('ABSPATH')) { exit; }

function rpmrdef_die_blocked($ip, $reason, $count = false, $http_status = null, $is_blacklisted = false) {
    rpmrdef_db_log_denial($ip, $reason);
    rpmrdef_db_increment_deny_count($ip);

    // Mantém a resposta lenta para IPs já identificados como blacklist, sem consulta adicional.
    if ($is_blacklisted) {
        usleep(5000000);
    }
    
    if ($count) rpmrdef_increment_count_until_deny($ip);
    
    rpmrdef_notify_if_severe($ip, $reason, '');

    $status = $http_status !== null ? (int) $http_status : 403;
    if (!in_array($status, rpmrdef_block_page_codes(), true)) { $status = 403; }
    if ($http_status === null && preg_match('/tentativas|força bruta|brute force|escalonamento/i', (string) $reason)) { $status = 429; }
    if (!rpmrdef_render_block_page($status)) {
        status_header($status);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'Acesso negado.';
    }

    exit;
}

