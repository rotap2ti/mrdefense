<?php
// rpmrdef_2fa_start_challenge.php
if (!defined('ABSPATH')) { exit; }

/**
 * Gera código + token, guarda num transient, manda pro Telegram e renderiza
 * a tela de confirmação — tudo dentro da MESMA resposta, sem redirect,
 * do mesmo jeito que o wp-login.php renderiza erro de senha errada.
 */
function rpmrdef_2fa_start_challenge(\WP_User $user, $remember, $redirect_to) {
    $code  = rpmrdef_2fa_generate_code();
    $token = bin2hex(random_bytes(20));

    set_transient('rpmrdef_2fa_' . $token, [
        'user_id'     => $user->ID,
        'code'        => $code,
        'attempts'    => 0,
        'remember'    => (bool) $remember,
        'redirect_to' => $redirect_to,
    ], RPMRDEF_2FA_CODE_TTL);

    if (!rpmrdef_2fa_send_telegram_code($code)) {
        delete_transient('rpmrdef_2fa_' . $token);
        login_header('Login bloqueado', '', null);
        echo '<div id="login_error">Não foi possível enviar o código de verificação pelo Telegram. Login bloqueado por segurança — tente novamente em instantes ou avise o administrador.</div>';
        echo '<p id="backtoblog"><a href="' . esc_url(wp_login_url()) . '">← Voltar ao login</a></p>';
        login_footer();
        exit;
    }

    rpmrdef_2fa_render_code_form($token);
}