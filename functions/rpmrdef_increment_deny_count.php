<?php 
// functions/rpmrdef_increment_deny_count.php
if (!defined('ABSPATH')) { exit; }

function rpmrdef_increment_count_until_deny($ip) {
    
    global $wpdb;

    $ip_hash = hash_hmac( 'sha256', $ip, wp_salt('auth') );

    // Prefixo + hash do IP Temp Count Down
    $cache_key = 'tcd_' . $ip_hash;

    // Recupera o contador daquele IP
    $countdown = get_transient($cache_key);
    
    // Se não existir, começa em 3
    if (false === $countdown) { $countdown = 3; }

    // Diminui o contador
    if ($countdown > 0) { $countdown--; set_transient( $cache_key, $countdown, HOUR_IN_SECONDS ); }

    if($countdown === 0) {
        $table_ipc = $wpdb->prefix . RPMRDEF_TABLE_IPCONTROL;
        $wpdb->insert($table_ipc, [
            'ip'        => $ip,
            'isblock'   =>  'sim',
            'list'  => 'black',
        ], ['%s', '%s', '%s']);
    }
}
