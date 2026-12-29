<?php
if (!defined('ABSPATH')) { exit; }

function mrdef_login_attempt_key(string $ip): string { return 'mrdef_login_fail_' . md5($ip); }

function mrdef_login_attempt_count(string $ip): int {
    return max(0, (int) get_transient(mrdef_login_attempt_key($ip)));
}

function mrdef_login_block_ip(string $ip): void {
    if (!(int) get_option('mrdef_enabled', 0)) return;
    if (!filter_var($ip, FILTER_VALIDATE_IP) || mrdef_is_listed($ip, 'white', 'não')) return;
    global $wpdb;
    $table = $wpdb->prefix . MRDEF_TABLE_IPCONTROL;
    $wpdb->query($wpdb->prepare(
        "INSERT INTO {$table} (ip, isblock, `range`, list, data) VALUES (%s, 'sim', '0', 'black', %s) ON DUPLICATE KEY UPDATE isblock = 'sim', list = 'black', data = VALUES(data)",
        $ip, current_time('mysql', true)
    ));
}

function mrdef_login_failed(string $username = ''): void {
    $ip = mrdef_get_client_ip();
    if (!$ip) return;

    // O registro é observabilidade, não bloqueio: grava todas as falhas,
    // inclusive quando a proteção geral está desligada ou o IP é whitelist.
    if (mrdef_db_register_bforce($username) === false) {
        global $wpdb;
        error_log('[Mr Defense] Falha ao registrar autenticação malsucedida: ' . $wpdb->last_error);
    }
    if (!(int) get_option('mrdef_enabled', 0) || mrdef_is_listed($ip, 'white', 'não')) return;

    $key = mrdef_login_attempt_key($ip);
    $count = mrdef_login_attempt_count($ip) + 1;
    set_transient($key, $count, 15 * MINUTE_IN_SECONDS);
    if ($count >= 3) {
        mrdef_login_block_ip($ip);
        mrdef_notify_if_severe($ip, 'IP bloqueado após três tentativas de login malsucedidas.');
    }
}

function mrdef_login_succeeded(string $username, WP_User $user): void {
    $ip = mrdef_get_client_ip();
    if ($ip) delete_transient(mrdef_login_attempt_key($ip));
}

function mrdef_login_geo_gate(): void {
    if (!(int) get_option('mrdef_enabled', 0)) return;
    if (isset($_GET['mrdef_captcha_image'])) {
        $id = sanitize_key(wp_unslash($_GET['mrdef_captcha_image']));
        $phrase = get_transient('mrdef_captcha_' . $id);
        if (!$phrase || !class_exists('Gregwar\\Captcha\\CaptchaBuilder')) { status_header(404); exit; }
        $builder = new \Gregwar\Captcha\CaptchaBuilder((string) $phrase);
        $builder->build();
        nocache_headers();
        header('Content-Type: image/jpeg');
        $builder->output();
        exit;
    }
    $ip = mrdef_get_client_ip();
    if (!$ip) { status_header(403); exit('Acesso negado.'); }
    if (mrdef_is_listed($ip, 'white', 'não')) return;
    if (mrdef_is_listed($ip, 'black', 'sim')) { mrdef_die_blocked($ip, 'IP bloqueado após tentativas de login.', false, 403, true); }
    $geo = mrdef_ip_geo_lookup($ip);
    if (strtolower((string) ($geo['country_code2'] ?? '')) !== 'br') {
        mrdef_die_blocked($ip, 'A página de login está disponível somente para IPs do Brasil ou da whitelist.');
    }
}

function mrdef_login_captcha_render(): void {
    if (!(int) get_option('mrdef_enabled', 0)) return;
    $ip = mrdef_get_client_ip();
    if (!$ip || mrdef_login_attempt_count($ip) < 1) return;
    if (!class_exists('Gregwar\\Captcha\\CaptchaBuilder')) {
        echo '<p class="message">O CAPTCHA não está instalado. Execute <code>composer install</code> na pasta do plugin.</p>';
        return;
    }
    $id = wp_generate_password(24, false, false);
    $phrase = substr(str_shuffle('23456789ABCDEFGHJKLMNPQRSTUVWXYZ'), 0, 6);
    set_transient('mrdef_captcha_' . $id, $phrase, 10 * MINUTE_IN_SECONDS);
    printf('<p><label for="mrdef_captcha_answer">Verificação de segurança</label><br><img src="%s" alt="CAPTCHA" width="200" height="70"><br><input type="text" name="mrdef_captcha_answer" id="mrdef_captcha_answer" autocomplete="off" required><input type="hidden" name="mrdef_captcha_id" value="%s"></p>', esc_url(add_query_arg('mrdef_captcha_image', $id, wp_login_url())), esc_attr($id));
}

function mrdef_login_captcha_validate($user, $username, $password) {
    if (!(int) get_option('mrdef_enabled', 0)) return $user;
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') return $user;
    if (isset($_POST['action']) && sanitize_key(wp_unslash($_POST['action'])) !== 'login') return $user;
    $ip = mrdef_get_client_ip();
    if (!$ip || mrdef_login_attempt_count($ip) < 1) return $user;
    $id = isset($_POST['mrdef_captcha_id']) ? sanitize_key(wp_unslash($_POST['mrdef_captcha_id'])) : '';
    $expected = $id ? get_transient('mrdef_captcha_' . $id) : false;
    $answer = isset($_POST['mrdef_captcha_answer']) ? strtoupper(trim(sanitize_text_field(wp_unslash($_POST['mrdef_captcha_answer'])))) : '';
    if (!$expected || !hash_equals(strtoupper((string) $expected), $answer)) {
        if ($id) delete_transient('mrdef_captcha_' . $id);
        return new WP_Error('mrdef_captcha_invalid', __('CAPTCHA incorreto ou expirado.', 'mr-defense'));
    }
    delete_transient('mrdef_captcha_' . $id);
    return $user;
}

add_action('login_init', 'mrdef_login_geo_gate', 0);
add_action('login_form', 'mrdef_login_captcha_render');
// Execute after other authentication callbacks so a later filter cannot
// replace the CAPTCHA error with an authenticated user.
add_filter('authenticate', 'mrdef_login_captcha_validate', PHP_INT_MAX, 3);
add_action('wp_login_failed', 'mrdef_login_failed', 10, 1);
add_action('wp_login', 'mrdef_login_succeeded', 10, 2);
