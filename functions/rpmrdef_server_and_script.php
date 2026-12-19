<?php 
// functions/rpmrdef_server_and_script.php
if (!defined('ABSPATH')) { exit; }

function rpmrdef_server_and_script() {
    $scheme = 'http';
    
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        $scheme = 'https';
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_PROTO'])) {
        $scheme = $_SERVER['HTTP_X_FORWARDED_PROTO'];
    }

    $host =
        $_SERVER['HTTP_HOST']
        ?? $_SERVER['SERVER_NAME']
        ?? $_SERVER['HOSTNAME']
        ?? 'localhost';

    $page = (isset($_SERVER['REQUEST_URI']) ? esc_url_raw($_SERVER['REQUEST_URI']) : '');

    return $scheme . '://' . $host . $page;
}
