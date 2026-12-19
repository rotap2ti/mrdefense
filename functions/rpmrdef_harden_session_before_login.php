<?php 
// functions/rpmrdef_harden_session_before_login.php
if (!defined('ABSPATH')) { exit; }

function rpmrdef_harden_session_before_login() {

    if (headers_sent()) { return; }

    // Força cookies somente via HTTP (JS não acessa)
    @ini_set('session.cookie_httponly', '1');

    // Força cookies apenas via HTTPS (se aplicável)
    if (is_ssl()) { @ini_set('session.cookie_secure', '1'); }

    // Impede uso de SID via URL
    @ini_set('session.use_only_cookies', '1');

    // Reforço adicional (PHP >= 7.3)
    if (PHP_VERSION_ID >= 70300) { @ini_set('session.cookie_samesite', 'Strict'); }
}
