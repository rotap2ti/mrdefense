<?php
// rpmrdef_2fa_maybe_intercept.php
if (!defined('ABSPATH')) { exit; }

function rpmrdef_2fa_maybe_intercept($user, $username, $password) {
    if (!(int) get_option('rpmrdef_enabled', 0)) {
        return $user;
    }
    if (!($user instanceof \WP_User)) {
        return $user;
    }
    if (empty($GLOBALS['pagenow']) || $GLOBALS['pagenow'] !== 'wp-login.php') {
        return $user;
    }
    if ((int) get_option('rpmrdef_2fa_enabled', 0) !== 1) {
        return $user;
    }

    $remember    = !empty($_POST['rememberme']);
    $redirect_to = !empty($_POST['redirect_to']) ? esc_url_raw(wp_unslash($_POST['redirect_to'])) : admin_url();

    rpmrdef_2fa_start_challenge($user, $remember, $redirect_to);
    // start_challenge sempre termina em exit — nunca retorna de fato.
}
