<?php 
// functions/rpmrdef_bruteforce_should_block.php
if (!defined('ABSPATH')) { exit; }

function rpmrdef_bruteforce_should_block($ip) {
    $threshold = (int)get_option('rpmrdef_bruteforce_threshold', 5);
    $window = (int)get_option('rpmrdef_bruteforce_window', 300);
    $key = 'rpmrdef_bf_' . md5($ip);
    $data = get_transient($key);
    if (!is_array($data)) { $data = ['count' => 0, 'first' => time(), 'penalty' => 0]; }

    // Se está penalizado
    if ($data['penalty'] > time()) {
        return true;
    }

    // Se dentro da janela e excedeu threshold
    if ((time() - $data['first']) <= $window && $data['count'] >= $threshold) {
        $base = (int)get_option('rpmrdef_penalty_base_minutes', 10);
        // Escalonamento progressivo
        $multiplier = min(10, max(1, floor($data['count'] / $threshold)));
        $ban_minutes = $base * $multiplier;
        $data['penalty'] = time() + ($ban_minutes * 60);
        set_transient($key, $data, $ban_minutes * 60);
        return true;
    }
    return false;
}
