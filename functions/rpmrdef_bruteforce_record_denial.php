<?php 
// functions/rpmrdef_bruteforce_record_denial.php
if (!defined('ABSPATH')) { exit; }

function rpmrdef_bruteforce_record_denial($ip) {
    $threshold = (int)get_option('rpmrdef_bruteforce_threshold', 5);
    $window = (int)get_option('rpmrdef_bruteforce_window', 300);
    $key = 'rpmrdef_bf_' . md5($ip);
    $data = get_transient($key);
    if (!is_array($data)) { $data = ['count' => 0, 'first' => time(), 'penalty' => 0]; }

    if ((time() - $data['first']) > $window) {
        $data['count'] = 1;
        $data['first'] = time();
    } else {
        $data['count']++;
    }

    set_transient($key, $data, $window);
}
