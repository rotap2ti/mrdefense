<?php
// mrdef_2fa_handle_code_submission.php
if (!defined('ABSPATH')) { exit; }

function mrdef_2fa_handle_code_submission() {
    if (!(int) get_option('mrdef_enabled', 0)) {
        return;
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['mrdef_2fa_code'], $_POST['mrdef_2fa_token'])) {
        return;
    }

    check_admin_referer('mrdef_2fa_verify');

    $token   = sanitize_text_field(wp_unslash($_POST['mrdef_2fa_token']));
    $pending = get_transient('mrdef_2fa_' . $token);

    if ($pending === false) {
        login_header('Código expirado', '', null);
        echo '<p class="message">O código expirou ou já foi usado. <a href="' . esc_url(wp_login_url()) . '">Faça login novamente</a>.</p>';
        login_footer();
        exit;
    }

    $submitted = preg_replace('/\D/', '', wp_unslash($_POST['mrdef_2fa_code']));

    if ($submitted !== '' && hash_equals((string) $pending['code'], (string) $submitted)) {
        delete_transient('mrdef_2fa_' . $token);

        $user = get_user_by('id', (int) $pending['user_id']);
        if ($user) {
            wp_set_auth_cookie($user->ID, !empty($pending['remember']));
            do_action('wp_login', $user->user_login, $user);
            wp_safe_redirect($pending['redirect_to'] ?: admin_url());
            exit;
        }
    }

    // Código incorreto
    $pending['attempts']++;
    $ip           = function_exists('mrdef_get_client_ip') ? mrdef_get_client_ip() : ($_SERVER['REMOTE_ADDR'] ?? '');
    $max_attempts = 3;
    if (function_exists('mrdef_login_failed')) {
        $user_for_failure = get_user_by('id', (int) $pending['user_id']);
        mrdef_login_failed($user_for_failure ? $user_for_failure->user_login : '');
    }

    if ($pending['attempts'] >= $max_attempts) {
        delete_transient('mrdef_2fa_' . $token);

        if ($ip && function_exists('mrdef_login_block_ip')) {
            mrdef_login_block_ip($ip);
        } elseif ($ip && function_exists('mrdef_db_add_ip')) {
            mrdef_db_add_ip($ip, 'black', 'sim', '0');
        }
        if (function_exists('mrdef_die_blocked')) {
            mrdef_die_blocked($ip, "Muitas tentativas incorretas do código 2FA.", true);
        }
        wp_die('Muitas tentativas incorretas. Acesso bloqueado.', 'Bloqueado', ['response' => 403]);
    }

    set_transient('mrdef_2fa_' . $token, $pending, MRDEF_2FA_CODE_TTL);

    mrdef_2fa_render_code_form($token, sprintf('Código incorreto. Tentativas restantes: %d.', $max_attempts - $pending['attempts']));
}
