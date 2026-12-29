<?php
// pages/page_htaccess_ips.php
if (!defined('ABSPATH')) { exit; }

/** Return exact IP addresses from Apache `deny from` directives, cached briefly. */
function rpmrdef_htaccess_denied_ips($refresh = false) {
    $cache_key = 'rpmrdef_htaccess_denied_ips_v1';
    if (!$refresh) {
        $cached = get_transient($cache_key);
        if (is_array($cached)) {
            return $cached;
        }
    }

    $path = trailingslashit(ABSPATH) . '.htaccess';
    $ips = [];
    if (is_file($path) && is_readable($path)) {
        $lines = file($path, FILE_IGNORE_NEW_LINES);
        if (is_array($lines)) {
            foreach ($lines as $line) {
                if (preg_match('/^\s*deny\s+from\s+([^\s#]+)\s*(?:#.*)?$/i', $line, $match)) {
                    $ip = trim($match[1]);
                    if (filter_var($ip, FILTER_VALIDATE_IP)) {
                        $ips[] = $ip;
                    }
                }
            }
        }
    }
    $ips = array_values(array_unique($ips));
    set_transient($cache_key, $ips, 5 * MINUTE_IN_SECONDS);
    return $ips;
}

/** Read denied IPs recorded by Mr Defense and log addresses absent from .htaccess. */
function rpmrdef_htaccess_unlisted_ips() {
    global $wpdb;
    $cache_key = 'rpmrdef_htaccess_candidates_v1';
    $cached = get_transient($cache_key);
    if (is_array($cached)) {
        return $cached;
    }

    $table = $wpdb->prefix . RPMRDEF_TABLE_LOGS;
    $logged_ips = $wpdb->get_col("SELECT ip FROM {$table} GROUP BY ip ORDER BY MAX(data) DESC");
    $present = rpmrdef_htaccess_denied_ips();
    $unlisted = [];
    foreach ((array) $logged_ips as $ip) {
        $ip = trim((string) $ip);
        if (filter_var($ip, FILTER_VALIDATE_IP) && !in_array($ip, $present, true)) {
            $unlisted[] = $ip;
        }
    }
    $unlisted = array_values(array_unique($unlisted));
    $old_log = get_option('rpmrdef_htaccess_ip_log', []);
    $log = is_array($old_log) ? $old_log : [];
    $known = array_column($log, 'ip');
    $now = current_time('mysql');
    foreach ($unlisted as $ip) {
        if (!in_array($ip, $known, true)) {
            $log[] = ['ip' => $ip, 'first_seen' => $now, 'status' => 'pending'];
        }
    }
    update_option('rpmrdef_htaccess_ip_log', array_slice($log, -1000), false);
    set_transient($cache_key, $unlisted, 60);
    return $unlisted;
}

function rpmrdef_render_htaccess_ips() {
    if (!current_user_can('manage_options')) { return; }
    $denied = rpmrdef_htaccess_denied_ips(true);
    $unlisted = rpmrdef_htaccess_unlisted_ips();
    $log = get_option('rpmrdef_htaccess_ip_log', []);
    ?>
    <div class="wrap">
        <h1>IPs do .htaccess</h1>
        <p>IPs encontrados em diretivas <code>deny from</code>: <strong><?php echo esc_html((string) count($denied)); ?></strong></p>
        <?php if (isset($_GET['included'])): ?><div class="notice notice-success is-dismissible"><p>IPs selecionados processados em uma única operação de escrita.</p></div><?php endif; ?>
        <h2>IPs registrados pelo Mr Defense que ainda não constam no .htaccess</h2>
        <?php if (!$unlisted): ?><p>Nenhum IP pendente foi encontrado.</p><?php else: ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <input type="hidden" name="action" value="rpmrdef_htaccess_include_ip">
        <?php wp_nonce_field('rpmrdef_htaccess_include_ips'); ?>
        <table class="widefat striped"><thead><tr><th class="check-column"><input type="checkbox" id="rpmrdef-htaccess-select-all" aria-label="Selecionar todos os IPs"></th><th>IP</th><th>Primeiro registro</th></tr></thead><tbody>
        <?php foreach ($unlisted as $ip):
            $entry = null;
            foreach ((array) $log as $row) { if (($row['ip'] ?? '') === $ip) { $entry = $row; break; } }
            ?>
            <tr><th class="check-column"><input type="checkbox" name="ips[]" value="<?php echo esc_attr($ip); ?>" aria-label="Selecionar IP <?php echo esc_attr($ip); ?>"></th><td><code><?php echo esc_html($ip); ?></code></td><td><?php echo esc_html($entry['first_seen'] ?? ''); ?></td></tr>
        <?php endforeach; ?></tbody></table>
        <p><button class="button button-primary" type="submit">Incluir selecionados</button></p>
        </form>
        <script>(function(){var all=document.getElementById('rpmrdef-htaccess-select-all');if(!all)return;all.addEventListener('change',function(){document.querySelectorAll('input[name="ips[]"]').forEach(function(box){box.checked=all.checked;});});})();</script>
        <?php endif; ?>
        <h2>Log próprio</h2><table class="widefat striped"><thead><tr><th>IP</th><th>Primeiro registro</th><th>Status</th></tr></thead><tbody>
        <?php foreach (array_reverse((array) $log) as $row): ?><tr><td><code><?php echo esc_html($row['ip'] ?? ''); ?></code></td><td><?php echo esc_html($row['first_seen'] ?? ''); ?></td><td><?php echo esc_html(($row['status'] ?? '') === 'included' ? 'Incluído' : 'Pendente'); ?></td></tr><?php endforeach; ?>
        </tbody></table>
    </div>
    <?php
}

function rpmrdef_htaccess_include_ip() {
    if (!current_user_can('manage_options')) { wp_die(esc_html__('Acesso negado.', 'mr-defense'), 403); }
    check_admin_referer('rpmrdef_htaccess_include_ips');
    $submitted_ips = isset($_POST['ips']) && is_array($_POST['ips']) ? wp_unslash($_POST['ips']) : [];
    if (!$submitted_ips || count($submitted_ips) > 1000) {
        wp_die(esc_html__('Selecione até 1000 endereços IP para incluir.', 'mr-defense'));
    }
    $ips = [];
    foreach ($submitted_ips as $candidate) {
        if (!is_string($candidate)) { continue; }
        $ip = trim(sanitize_text_field($candidate));
        if (filter_var($ip, FILTER_VALIDATE_IP)) { $ips[] = $ip; }
    }
    $ips = array_values(array_unique($ips));
    if (!$ips) { wp_die(esc_html__('Nenhum endereço IP válido foi selecionado.', 'mr-defense')); }

    $path = trailingslashit(ABSPATH) . '.htaccess';
    if (is_link($path) || !is_file($path) || !is_readable($path) || !is_writable($path)) {
        wp_die(esc_html__('Não foi possível acessar o .htaccess com segurança.', 'mr-defense'));
    }
    $handle = @fopen($path, 'c+');
    if (!$handle || !flock($handle, LOCK_EX)) {
        if (is_resource($handle)) { fclose($handle); }
        wp_die(esc_html__('Não foi possível bloquear o .htaccess para escrita.', 'mr-defense'));
    }
    $contents = stream_get_contents($handle);
    if ($contents === false) { flock($handle, LOCK_UN); fclose($handle); wp_die(esc_html__('Falha ao ler o .htaccess.', 'mr-defense')); }
    $present = [];
    foreach (preg_split('/\r\n|\n|\r/', $contents) as $line) {
        if (preg_match('/^\s*deny\s+from\s+([^\s#]+)\s*(?:#.*)?$/i', $line, $match) && filter_var($match[1], FILTER_VALIDATE_IP)) {
            $present[] = $match[1];
        }
    }
    $to_add = array_values(array_diff($ips, $present));
    if ($to_add) {
        $prefix = ($contents !== '' && !preg_match('/(?:\r\n|\n|\r)$/', $contents)) ? PHP_EOL : '';
        $append = $prefix . implode(PHP_EOL, array_map(static function ($ip) { return 'deny from ' . $ip; }, $to_add)) . PHP_EOL;
        fseek($handle, 0, SEEK_END);
        $written = fwrite($handle, $append);
        if ($written !== strlen($append) || !fflush($handle)) { flock($handle, LOCK_UN); fclose($handle); wp_die(esc_html__('Falha ao gravar os IPs selecionados.', 'mr-defense')); }
    }
    flock($handle, LOCK_UN);
    fclose($handle);
    rpmrdef_htaccess_denied_ips(true);
    $log = get_option('rpmrdef_htaccess_ip_log', []);
    $log = is_array($log) ? $log : [];
    foreach ($log as &$row) { if (in_array(($row['ip'] ?? ''), $ips, true)) { $row['status'] = 'included'; } }
    unset($row);
    update_option('rpmrdef_htaccess_ip_log', $log, false);
    delete_transient('rpmrdef_htaccess_candidates_v1');
    wp_safe_redirect(admin_url('admin.php?page=mrdef-htaccess-ips&included=1'));
    exit;
}
add_action('admin_post_rpmrdef_htaccess_include_ip', 'rpmrdef_htaccess_include_ip');
