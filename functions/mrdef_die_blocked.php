<?php 
// functions/mrdef_die_blocked.php
if (!defined('ABSPATH')) { exit; }

function mrdef_die_blocked($ip, $reason, $count = false) { 
    
    mrdef_db_log_denial($ip, $reason);
    
    mrdef_db_increment_deny_count($ip);
    
    if ($count) mrdef_increment_count_until_deny($ip);
    
    status_header(403);
    header('Content-Type: text/plain; charset=utf-8');
    $type = function_exists('mrdef_message_type_for_reason') ? mrdef_message_type_for_reason((string) $reason) : 'firewall';
    $values = function_exists('mrdef_message_values') ? mrdef_message_values((string) $ip, (string) $reason, $type) : [];
    $web_key = 'mrdef_message_' . $type . '_web';
    $specific = trim((string) get_option($web_key, ''));
    $web_message = function_exists('mrdef_message_for_channel')
        ? mrdef_message_for_channel($type, 'web', $values, (string) get_option('mrdef_block_message', 'Acesso negado. Este endereço IP não está autorizado.'))
        : (string) get_option('mrdef_block_message', 'Acesso negado. Este endereço IP não está autorizado.');
    echo esc_html($web_message);
    if ($reason !== '' && strpos($specific, '{reason}') === false) echo "\n" . esc_html((string) $reason);
    // Notificação para bloqueios severos
    mrdef_notify_if_severe($ip, $reason, '');

    exit;
}

