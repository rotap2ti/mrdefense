<?php
// includes/admin/twofactor.php
if (!defined('ABSPATH')) { exit; }

if (!defined('MRDEF_2FA_CODE_TTL')) { define('MRDEF_2FA_CODE_TTL', 300); } // 5 minutos

/**
 * Intercepta o login logo depois que usuário/senha batem certo.
 * Só age no formulário normal do wp-login.php — nunca em XML-RPC, REST
 * ou application passwords, pra não travar integrações existentes.
 */
add_filter('authenticate', 'mrdef_2fa_maybe_intercept', 40, 3);