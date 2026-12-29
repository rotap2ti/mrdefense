<?php  
// includes/admin/settings.php
if (!defined('ABSPATH')) { exit; } 

function rpmrdef_render_settings() {
    $save = null;
    if (!current_user_can('manage_options')) { return; }

    wp_enqueue_style('mrdef-admincss',      RPMRDEF_PLUGIN_URL . 'assets/css/admin.css',                      [], RPMRDEF_VERSION);
    wp_enqueue_style('mrdef-card',          RPMRDEF_PLUGIN_URL . 'assets/css/mrdef-card.css',                 ['mrdef-admincss'], RPMRDEF_VERSION);
    wp_enqueue_style('mrdef-select',        RPMRDEF_PLUGIN_URL . 'assets/css/mrdef-select.css',               ['mrdef-admincss'], RPMRDEF_VERSION);
    wp_enqueue_style('mrdef-bootstrap.min', RPMRDEF_PLUGIN_URL . 'assets/css/externo_bootstrap.min.css',      [], '5.3.8', 'all');    

    wp_enqueue_script('apexcharts-js', RPMRDEF_PLUGIN_URL . 'assets/js/externo_bootstrap.bundle.min.js', [], null, true);
    
    $ip = rpmrdef_get_client_ip();
    if (isset($_POST['rpmrdef_save_config'])) {
        check_admin_referer('rpmrdef_settings_nonce');
        $rpmrdef_bin = [
            'rpmrdef_enabled',
            'rpmrdef_enable_httponly',
            'rpmrdef_abuseipdb_register_reputation',
            'rpmrdef_allow_residential_only',
            'rpmrdef_block_admin_ajax',
            'rpmrdef_block_wp_admin',
            'rpmrdef_enable_heuristics',
            'rpmrdef_enable_useragent_filter',
            'rpmrdef_reputation_enabled',
            'rpmrdef_vpn_proxy_block_enabled',
            'rpmrdef_webhook_enabled'
        ];
        foreach ($rpmrdef_bin as $bin) { 
            update_option( $bin, (!empty($_POST[$bin]) && $_POST[$bin] === 'on') ? 1 : 0, false );
        }



$rpmrdef_val = [
    'rpmrdef_telegram_chat_id',
    'rpmrdef_telegram_token',
    'rpmrdef_api_geo_tkn',
    'rpmrdef_abuseipdb_token',
    'rpmrdef_abuseipdb_min_reputation',
    'rpmrdef_limit_user_agent_name',
    'rpmrdef_block_mode_level',
    'rpmrdef_heuristic_level',
    'rpmrdef_register_log_level',
    'rpmrdef_2fa_telegram_chat_id',
    'rpmrdef_2fa_telegram_token',
];


        foreach ($rpmrdef_val as $opt) {
            if (isset($_POST[$opt])) {
                update_option($opt, sanitize_text_field(wp_unslash($_POST[$opt])), false);
            }
        }
        $trusted_proxy_raw = sanitize_textarea_field(wp_unslash($_POST['rpmrdef_trusted_proxy_ips'] ?? ''));
        $trusted_proxy_ips = preg_split('/[\r\n,]+/', $trusted_proxy_raw);
        $trusted_proxy_ips = array_values(array_unique(array_filter(array_map('trim', $trusted_proxy_ips), static fn($proxy_ip) => filter_var($proxy_ip, FILTER_VALIDATE_IP))));
        update_option('rpmrdef_trusted_proxy_ips', $trusted_proxy_ips, false);
        $telegram_chat_id = trim((string) get_option('rpmrdef_telegram_chat_id', ''));
        $telegram_token = trim((string) get_option('rpmrdef_telegram_token', ''));
        $verified_fingerprint = (string) get_option('rpmrdef_telegram_verified_fingerprint', '');
        $telegram_verified = $telegram_chat_id !== '' && $telegram_token !== '' && $verified_fingerprint !== ''
            && hash_equals($verified_fingerprint, rpmrdef_telegram_credentials_fingerprint($telegram_chat_id, $telegram_token));
        $twofactor_ready = trim((string) get_option('rpmrdef_2fa_telegram_chat_id', '')) !== ''
            && trim((string) get_option('rpmrdef_2fa_telegram_token', '')) !== '';
        $auth_requested = !empty($_POST['rpmrdef_2fa_enabled']) && $_POST['rpmrdef_2fa_enabled'] === 'on';
        update_option('rpmrdef_2fa_enabled', ($auth_requested && $telegram_verified && $twofactor_ready) ? 1 : 0, false);
        $save = true;
    }
    if (isset($_POST['rpmrdef_add_my_ip'])) {
        check_admin_referer('rpmrdef_settings_nonce');
        rpmrdef_db_add_ip($ip, 'white', 'não', '0');
        echo '<div class="updated"><p>Seu IP foi adicionado à Whitelist.</p></div>';
    }
    if(rpmrdef_is_listed($ip, "white", "não")) {
        $isdisable = " disabled";
        $message = "IP já adicionado a Whitelist";
    } else {
        $isdisable = "";
        $message = "Adicionar à Whitelist"; 
    }
?>
<div class="wp-mrdef container-fluid pe-4 mrdef-settings">
    <header class="mrdef-page-hero">
        <span class="mrdef-page-eyebrow">AJUSTES DE SEGURANÇA</span>
        <h1>Mr Defense</h1>
        <p>Configurações avançadas, proteções e integrações.</p>
    </header>
    <?php
    $csv_result = isset($_GET['rpmrdef_csv_result']) && is_scalar($_GET['rpmrdef_csv_result']) ? sanitize_key(wp_unslash($_GET['rpmrdef_csv_result'])) : '';
    if ($csv_result !== ''):
        $csv_added = isset($_GET['rpmrdef_csv_added']) && is_scalar($_GET['rpmrdef_csv_added']) ? absint($_GET['rpmrdef_csv_added']) : 0;
        $csv_updated = isset($_GET['rpmrdef_csv_updated']) && is_scalar($_GET['rpmrdef_csv_updated']) ? absint($_GET['rpmrdef_csv_updated']) : 0;
        $csv_skipped = isset($_GET['rpmrdef_csv_skipped']) && is_scalar($_GET['rpmrdef_csv_skipped']) ? absint($_GET['rpmrdef_csv_skipped']) : 0;
        $csv_line = isset($_GET['rpmrdef_csv_line']) && is_scalar($_GET['rpmrdef_csv_line']) ? absint($_GET['rpmrdef_csv_line']) : 0;
        $csv_messages = [
            'invalid_format' => 'Arquivo recusado. Envie um CSV codificado em UTF-16 LE com BOM.',
            'invalid_csv' => 'CSV inválido. O cabeçalho deve ser lista,valor e o delimitador deve ser vírgula.',
            'invalid_row' => 'Há um registro inválido ou conflitante' . ($csv_line ? ' na linha ' . $csv_line : '') . '. Nenhuma alteração foi importada.',
            'upload_failed' => 'Não foi possível receber o arquivo enviado.',
            'database_error' => 'Ocorreu um erro ao gravar as listas. A importação foi interrompida.',
        ];
        if ($csv_result === 'success') {
            $csv_notice_class = 'notice-success';
            $csv_notice_text = sprintf('Importação concluída: %1$d adicionados, %2$d atualizados e %3$d duplicados ignorados.', $csv_added, $csv_updated, $csv_skipped);
        } else {
            $csv_notice_class = 'notice-error';
            $csv_notice_text = $csv_messages[$csv_result] ?? 'Não foi possível importar o arquivo CSV.';
        }
        ?>
        <div class="notice <?php echo esc_attr($csv_notice_class); ?> inline"><p><?php echo esc_html($csv_notice_text); ?></p></div>
    <?php endif; ?>

    <form id="mrdefIpListsCsvExportForm" class="mrdef-csv-action-form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <input type="hidden" name="action" value="rpmrdef_ip_lists_csv_export">
        <?php wp_nonce_field('rpmrdef_ip_lists_csv_export'); ?>
    </form>
    <form id="mrdefIpListsCsvImportForm" class="mrdef-csv-action-form" method="post" enctype="multipart/form-data" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <input type="hidden" name="action" value="rpmrdef_ip_lists_csv_import">
        <?php wp_nonce_field('rpmrdef_ip_lists_csv_import'); ?>
    </form>

    <form method="post">
        <input type="hidden" name="action" value="rpmrdef_save_settings">
        <?php wp_nonce_field('rpmrdef_settings_nonce'); ?>

        <?php if($save !== null) echo '<div class="row"> 
            <div class="col-lg-6 offset-lg-3 col-md-6 offset-md-3 col-sm-6 offset-sm-3 text-center">
                <div class="alert alert-info shadow-sm">Alterações aplicadas com sucesso. </div>
            </div>
        </div>'; ?> 
        <div class="row">
            <div class="col-lg-12 h-100">
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-primary text-white">🔐 Proteções</div>
                    <div class="card-body">
                        <div class="row"> <?php
                            // Lista única de toggles — compartilhada com o painel do bot do Telegram
                            // (veja includes/telegram/panel.php -> rpmrdef_get_toggle_labels()).
                            $labels = rpmrdef_get_toggle_labels();
                            
                            function disabled_blk_adm ($val) {
                                if((($val == "rpmrdef_block_wp_admin") || ($val == "rpmrdef_enabled")) && (!rpmrdef_is_listed(rpmrdef_get_client_ip(), "white", "não"))) echo "disabled";
                            }
                            
                            $i = 0;
                            $telegram_chat_id = trim((string) get_option('rpmrdef_telegram_chat_id', ''));
                            $telegram_token = trim((string) get_option('rpmrdef_telegram_token', ''));
                            $verified_fingerprint = (string) get_option('rpmrdef_telegram_verified_fingerprint', '');
                            $telegram_verified = $telegram_chat_id !== '' && $telegram_token !== '' && $verified_fingerprint !== ''
                                && hash_equals($verified_fingerprint, rpmrdef_telegram_credentials_fingerprint($telegram_chat_id, $telegram_token));
                            $twofactor_ready = trim((string) get_option('rpmrdef_2fa_telegram_chat_id', '')) !== ''
                                && trim((string) get_option('rpmrdef_2fa_telegram_token', '')) !== '';
                            foreach ($labels as $k => $v): ?> 
                                <div class="form-check col-lg-3 col-md-4 col-sm-6">
                                    <input class="form-check-input" type="checkbox" style="float: none;" name="<?php echo esc_attr($k); ?>" <?php checked(get_option($k, $k === 'rpmrdef_enabled' ? 0 : 1)); ?> id="<?php echo esc_attr('mrdef-toggle-' . $k); ?>" <?php disabled_blk_adm ($k); ?><?php if ($k === 'rpmrdef_2fa_enabled' && (!$telegram_verified || !$twofactor_ready)) echo ' disabled'; ?>>
                                    <label class="form-check-label" for="<?php echo esc_attr('mrdef-toggle-' . $k); ?>"><?php echo esc_html($v); ?></label>
                                </div>
                            <?php $i++; endforeach; ?> 
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="row g-3">
            <div class="col-lg-6 d-flex flex-column gap-3 h-100">
                <!-- Lista Branca -->
                <div class="card shadow-sm mb-4 h-100">
                    <div class="card-header bg-secondary text-white">⚙️ Lista Branca</div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-lg-6 col-md-6 col-sm-6">
                                <div class="mb-3">
                                    <label>Seu IP Atual</label>
                                    <input type="text" class="form-control add-whiteval" value="<?php echo esc_attr($ip); ?>" disabled>
                                </div>
                            </div>
                            <div class="col-lg-6 col-md-6 col-sm-6">
                                <label></label>
                                <input type="button" style="display: block;" class="btn btn-primary add-whitebtn" data-ip="<?php echo esc_attr($ip); ?>" <?php echo $isdisable; ?> value="<?php echo esc_html($message); ?>" />
                            </div>
                        </div>
                        <?php wp_nonce_field('rpmrdef_add_my_ip_nonce', 'rpmrdef_add_my_ip_nonce'); ?>
                        <div class="mrdef-white-msg mt-2"></div>
                    </div>
                </div>
                <!-- Lista Branca -->
                <!-- Avançado -->
                <div class="card shadow-sm mb-4 h-100">
                    <div class="card-header bg-dark text-white">🌐 Avançado</div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-lg-6 col-md-6 col-sm-12">
                                <label>Modo de Bloqueio</label>
                                <select class="form-select w-100" name="rpmrdef_block_mode_level">
                                    <option>Selecione</option>
                                    <option value="soft" <?php selected(get_option('rpmrdef_block_mode_level', ''), 'soft'); ?>>Liberar todos os IPs</option>
                                    <option value="midl" <?php selected(get_option('rpmrdef_block_mode_level', ''), 'midl'); ?>>Liberar IPs fora do AbuseIP</option>
                                    <option value="hard" <?php selected(get_option('rpmrdef_block_mode_level', ''), 'hard'); ?>>Liberar somente WhiteList</option>
                                </select>
                            </div>
                            <div class="col-lg-6 col-md-6 col-sm-12">
                                <label>Nível de Heurística</label>
                                <select class="form-select w-100" name="rpmrdef_heuristic_level">
                                    <option>Selecione</option>
                                    <option value="easy" <?php selected(get_option('rpmrdef_heuristic_level', ''), 'easy'); ?>>Baixo</option>
                                    <option value="midl" <?php selected(get_option('rpmrdef_heuristic_level', ''), 'midl'); ?>>Médio</option>
                                    <option value="high" <?php selected(get_option('rpmrdef_heuristic_level', ''), 'high'); ?>>Alto</option>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-lg-6 col-md-6 col-sm-6">
                                    <label>Tamanho User Agente </label>
                                    <input type="number" name="rpmrdef_limit_user_agent_name" class="form-control" id="quantity" min="0" max="100" value="<?php echo get_option('rpmrdef_limit_user_agent_name', ''); ?>">
                            </div>
                            <div class="col-lg-6 col-md-6 col-sm-12">
                                <label>Tipo de Log</label>
                                <select class="form-select w-100" name="rpmrdef_register_log_level">
                                    <option>Selecione</option>
                                    <option value="basic" <?php selected(get_option('rpmrdef_register_log_level', ''), 'basic'); ?>>Básico</option>
                                    <option value="detailed" <?php selected(get_option('rpmrdef_register_log_level', ''), 'detailed'); ?>>Detalhado</option>
                                    <option value="full" <?php selected(get_option('rpmrdef_register_log_level', ''), 'full'); ?>>Completo</option>
                                </select>
                            </div>
                        </div>
                        <div class="mt-3"><label for="rpmrdef_trusted_proxy_ips">IPs de proxies confiáveis</label><textarea class="form-control" rows="3" id="rpmrdef_trusted_proxy_ips" name="rpmrdef_trusted_proxy_ips" placeholder="Um IP por linha"><?php echo esc_textarea(implode("\n", (array) get_option('rpmrdef_trusted_proxy_ips', []))); ?></textarea><small>Informe aqui os IPs dos proxies à frente do WordPress para aceitar os cabeçalhos que carregam o IP real do visitante. Deixe vazio se o servidor recebe conexões diretamente.</small></div>
                    </div>
                </div>
                <!-- Avançado -->
                <section class="card mrdef-ip-lists-csv-card">
                    <div class="card-header">Importar e exportar listas CSV</div>
                    <div class="card-body">
                        <p>Exporte ou importe IPs da blacklist e whitelist, além de links liberados e proibidos.</p>
                        <p class="description">O arquivo deve ser CSV UTF-16 LE com BOM, delimitado por vírgulas e com cabeçalho <code>lista,valor</code>. Use <code>blacklist</code>, <code>whitelist</code>, <code>links_liberados</code> ou <code>links_proibidos</code> na coluna lista. A importação valida o arquivo antes de gravar, atualiza IPs existentes e ignora duplicados; não remove entradas ausentes do CSV. Limite: 8 MB.</p>
                        <div class="mrdef-ip-lists-csv-actions">
                            <button type="submit" form="mrdefIpListsCsvExportForm" class="btn btn-outline-primary">Exportar CSV UTF-16 LE</button>
                            <label for="mrdefIpListsCsvFile">Arquivo CSV</label>
                            <input id="mrdefIpListsCsvFile" type="file" form="mrdefIpListsCsvImportForm" name="rpmrdef_ip_lists_csv_file" accept=".csv,text/csv" required>
                            <button type="submit" form="mrdefIpListsCsvImportForm" class="btn btn-primary">Importar CSV</button>
                        </div>
                    </div>
                </section>
            </div>
            <div class="col-lg-6 d-flex flex-column gap-3 h-100">
                
                                <!-- Web Hooks -->
                <div class="card">
                    <div class="card-header bg-secondary text-white">⚙️ Web Hooks</div>
                    <div class="card-body">
                        <?php $define_navs = "flex-sm-fill text-sm-center flex-md-fill text-md-center flex-lg-fill text-lg-center ";?>
                        <!-- Nav Tabs / Web Hooks-->
                        <ul class="nav flex-column flex-lg-row flex-md-row flex-sm-row nav-tabs" id="myTab" role="tablist">
                            <li class="<?php echo $define_navs; ?>nav-item" role="presentation">
                                <a class="nav-link active" id="telegram-tab" data-bs-toggle="tab" data-bs-target="#telegram" type="button" role="tab" aria-controls="telegram" aria-selected="true"> Telegram </a>
                            </li>
                            <li class="<?php echo $define_navs; ?>nav-item" role="presentation">
                                <a class="nav-link" id="tfa-tab" data-bs-toggle="tab" data-bs-target="#tfa" type="button" role="tab" aria-controls="tfa" aria-selected="false"> 2FA </a>
                            </li>
                            <li class="<?php echo $define_navs; ?>nav-item" role="presentation">
                                <a class="nav-link" id="geoip-tab" data-bs-toggle="tab" data-bs-target="#geoip" type="button" role="tab" aria-controls="geoip" aria-selected="false"> GEO IP </a>
                            </li>
                            <li class="<?php echo $define_navs; ?>nav-item" role="presentation">
                                <a class="nav-link" id="abuseip-tab" data-bs-toggle="tab" data-bs-target="#abuseip" type="button" role="tab" aria-controls="abuseip" aria-selected="false"> AbuseIP </a>
                            </li>
                        </ul>
                        <!-- Nav Tabs -->

                        <!-- Tab Content / Web Hooks-->
                        <div class="tab-content border-0" id="myTabContent">
                            <div class="tab-pane fade show active" id="telegram" role="tabpanel" aria-labelledby="telegram-tab">
                                <!-- TELEGRAM -->
                                <div class="card">
                                    <div class="card-body">
                                        <div class="mb-3">
                                            <label>ID Telegram</label>
                                            <input type="text" class="form-control tchat_id_value" name="rpmrdef_telegram_chat_id" value="<?php echo esc_attr(get_option('rpmrdef_telegram_chat_id', '')); ?>">
                                        </div>
                                        <div class="mb-3">
                                            <label>Token</label>
                                            <input type="text" class="form-control ttoken_value" name="rpmrdef_telegram_token" value="<?php echo esc_attr(get_option('rpmrdef_telegram_token', '')); ?>">
                                        </div>
                                        <div class="mb-3">
                                            <label>&nbsp;</label>
                                            <button type="button" class="form-control btn btn-outline-primary send-telegram" data-verified="<?php echo $telegram_verified ? '1' : '0'; ?>">TESTE DE ENVIO DE MENSAGEM</button>
                                            <?php wp_nonce_field('rpmrdef_test_telegram', 'rpmrdef_test_telegram_nonce'); ?>
                                        </div>
                                        <div class="mb-3">
                                            <label>&nbsp;</label>
                                            <button type="button" class="form-control btn btn-outline-dark register-webhook">🔗 ATIVAR BOT (REGISTRAR WEBHOOK)</button>
                                            <small class="text-muted d-block mt-1">Endpoint: <code><?php echo esc_html(function_exists('rpmrdef_telegram_webhook_url') ? rpmrdef_telegram_webhook_url() : ''); ?></code></small>
                                        </div>
                                    </div>
                                </div>
                                <br>
                                <p> A criação do Token para uso do bot do telegram, pode ser pesquisado na internet.<br>
                                O principal meio é através do BotFather, que concentra todas as ferramentas necessárias para criação e elaboração de um bot.<br>
                                Através do BotFather, copie ID e o token que foi gerado, cole cada um em seus respectivos campos.<br>
                                Depois de salvar Token e ID, clique em "ATIVAR BOT" uma vez — isso registra o endpoint acima no Telegram. Envie <code>/painel</code> para o bot para controlar as proteções por lá.
                                </p>
                                <!-- TELEGRAM -->
                            </div>
                            <!-- div class="tab-pane fade" id="tfa" role="tabpanel" aria-labelledby="tfa-tab" -->
<div class="tab-pane fade" id="tfa" role="tabpanel" aria-labelledby="tfa-tab">
    <!-- 2FA -->
    <div class="card">
        <div class="card-body">
            <p class="text-muted">A autenticação em duas etapas é controlada pelo item “Ativar Autenticação” em Proteções. Ela só pode ser ativada após validar o bot da aba Telegram e preencher os dois campos desta aba.</p>
            <div class="mb-3">
                <label>ID Telegram</label>
                <input type="text" class="form-control tfa_chat_id_value" name="rpmrdef_2fa_telegram_chat_id" value="<?php echo esc_attr(get_option('rpmrdef_2fa_telegram_chat_id', '')); ?>">
            </div>
            <div class="mb-3">
                <label>Token</label>
                <input type="text" class="form-control tfa_token_value" name="rpmrdef_2fa_telegram_token" value="<?php echo esc_attr(get_option('rpmrdef_2fa_telegram_token', '')); ?>">
            </div>
        </div>
    </div>
    <br>
    <p>
        ID e Token de um bot do Telegram dedicado ao envio do código de verificação (2FA) no login do wp-admin. Pode ser o mesmo bot da aba "Telegram" ou um bot separado.
    </p>
    <!-- 2FA -->
</div>
                            <!-- /div -->
                            <div class="tab-pane fade" id="geoip" role="tabpanel" aria-labelledby="geoip-tab">
                                <!-- GEO IP -->
                                <div class="card">
                                    <div class="card-body">
                                            <div class="mb-3">
                                                <label>Geo IP Token</label>
                                                <input type="text" class="form-control ipgeo_value" name="rpmrdef_api_geo_tkn" value="<?php echo get_option('rpmrdef_api_geo_tkn', ''); ?>">
                                            </div>
                                            <div class="mb-3">
                                                <label>&nbsp;</label>
                                                <button  type="button" class="form-control btn btn-outline-success test-ipgeo">TESTE DE CONFIGURAÇÃO IPGEO</button>
                                            </div>
                                    </div>
                                </div>
                                <br>
                                <p>
                                    Para gerar o token do GEO IP, será necessário se cadastrar no site: https://app.ipgeolocation.io/signup <br>
                                    Após o cadastro seguir o passo a passo parar gerar um token, e cole no campo Token.<br>
                                    Para validade se o token está correto e funcional, salve as configurações e clique no botão "TESTE DE CONFIGURAÇÃO IPGEO"
                                </p>
                                <!-- GEO IP -->
                            </div>
                            <div class="tab-pane fade" id="abuseip" role="tabpanel" aria-labelledby="abuseip-tab">
                                <!-- Reputação -->
                                <div class="card">
                                    <div class="card-body">
                                        <?php if(get_option("rpmrdef_reputation_enabled", '') === 0) $reput_disabled = " disabled"; else $reput_disabled = ""; ?>
                                        <div class="mb-3">
                                            <label>Abuse API Token</label>
                                            <input type="text" name="rpmrdef_abuseipdb_token" class="form-control abuseipdb_value" value="<?php echo get_option('rpmrdef_abuseipdb_token', ''); ?>"<?php echo $reput_disabled; ?>>
                                        </div>
                                        <div class="row mb-3 align-items-end">
                                            <div class="mb-3 col-6">
                                                <label for="quantity" class="form-label">Limite</label>
                                                <input type="number" name="rpmrdef_abuseipdb_min_reputation" class="form-control" id="quantity" min="0" max="100" value="<?php echo get_option('rpmrdef_abuseipdb_min_reputation', ''); ?>"<?php echo $reput_disabled; ?>>
                                            </div>
                                        
                                            <div class="mb-3 col-6 d-flex align-items-end">
                                                <div class="form-check">
                                                    <input type="checkbox" name="rpmrdef_abuseipdb_register_reputation" class="form-check-input" id="flexCheck_reg_reput" <?php if((int)get_option("rpmrdef_abuseipdb_register_reputation", '') === 1) echo "checked"; ?><?php echo $reput_disabled; ?>>
                                                    <label class="form-check-label" for="flexCheck_reg_reput">Registrar IPs?</label>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="mb-3">
                                            <label>&nbsp;</label>
                                            <button  type="button" class="form-control btn btn-outline-danger test-abuseip">TESTE DE CONFIGURAÇÃO ABUSE</button>
                                        </div>
                                    </div>
                                </div>
                                <br>
                                <p>
                                    Para gerar um token para validação de reputação, será necessário criar uma conta no site: https://www.abuseipdb.com/pricing<br>
                                    Escolha o tipo de conta que acredita ser compatível com seu site, podendo ser gratuita ou paga. 
                                </p>
                                <!-- Reputação -->
                            </div>
                            Todas as contas utilizadas, podem ser utilizadas no formato de custo gratuito. Demais ferramentas serão incluidas sem cobrança, podendo ser necessário criar novas contas.
                        </div>
                        <!-- Tab Content -->
                    </div>
                </div>
                <!-- Web Hooks -->
            </div>
        </div>
        <br>  
        <br>
        <div class="row">
            <div class="col-lg-6 offset-lg-3 col-md-6 offset-md-3 col-sm-6 offset-sm-3 text-center">
                <button name="rpmrdef_save_config" class="btn btn-success btn-lg">💾 Salvar Configurações</button>
            </div>
        </div>
    </form>
    <div class="toast-container position-fixed bottom-0 end-0 p-3" id="mrdefToastContainer"></div>
</div>

<script type="text/javascript">
jQuery(document).ready(function ($) {
    $('.test-ipgeo').on('click', function (e) {
        e.preventDefault();
        const btn = $(this);
        const val = $('.ipgeo_value').val();
        btn.prop('disabled', true).text('Consultando...');
        $.post(ajaxurl, {
            action: 'rpmrdef_test_ipgeo',
            token: val
        })
        .done(function (response) {
            if (response.success) {
                const data = response.data;
                alert(
                    "✅ API GEO IP Retornou sucesso.\n\nPode salvar as configurações."
                );
            } else {
                alert(
                    '❌ Falha no teste\n\n' +
                    (response.data.message || 'Erro desconhecido')
                );
            }
        })
        .fail(function () {
            alert('⚠️ Erro de comunicação AJAX com o servidor.');
        })
        .always(function () {
            btn.prop('disabled', false).text('TESTE DE CONFIGURAÇÃO IPGEO');
        });
    });
    $('.send-telegram').on('click', function (e) {
        e.preventDefault();
        const btn = $(this);
        btn.prop('disabled', true).text('Enviando...');
        const tch = $(".tchat_id_value").val();
        const tto = $(".ttoken_value").val();
        $.post(ajaxurl, {
            action: 'rpmrdef_test_telegram',
            chd: tch,
            api: tto,
            nonce: $('#rpmrdef_test_telegram_nonce').val()
        }) 
        .done(function (response) {
            if (response.success) {
                btn.data('verified', '1');
                alert('✅ Telegram respondeu com sucesso.\nMensagem entregue.');
            } else {
                btn.data('verified', '0');
                alert('❌ Telegram recusou o envio.\nMotivo: ' + response.data.message);
            }
            updateAuthenticationAvailability();

        })
        .fail(function () {
            alert('⚠️ Erro de comunicação AJAX com o servidor.');
        })
        .always(function () {
            btn.prop('disabled', false).text('TESTE DE ENVIO DE MENSAGEM');
        });
    });
    function updateAuthenticationAvailability() {
        const authToggle = $('#mrdef-toggle-rpmrdef_2fa_enabled');
        const verified = $('.send-telegram').data('verified') === '1' || $('.send-telegram').data('verified') === 1;
        const twoFactorFieldsFilled = $('.tfa_chat_id_value').val().trim() !== '' && $('.tfa_token_value').val().trim() !== '';
        const canEnable = verified && twoFactorFieldsFilled;
        authToggle.prop('disabled', !canEnable);
        if (!canEnable) authToggle.prop('checked', false);
    }
    $('.tchat_id_value, .ttoken_value').on('input', function () {
        $('.send-telegram').data('verified', '0');
        updateAuthenticationAvailability();
    });
    $('.tfa_chat_id_value, .tfa_token_value').on('input', updateAuthenticationAvailability);
    updateAuthenticationAvailability();
    $('.register-webhook').on('click', function (e) {
        e.preventDefault();
        const btn = $(this);
        btn.prop('disabled', true).text('Registrando...');
        $.post(ajaxurl, {
            action: 'rpmrdef_register_webhook',
            _wpnonce: $('input[name="_wpnonce"]').val()
        })
        .done(function (response) {
            if (response.success) {
                alert('✅ ' + response.data.message);
            } else {
                alert('❌ ' + (response.data.message || 'Erro desconhecido'));
            }
        })
        .fail(function () {
            alert('⚠️ Erro de comunicação AJAX com o servidor.');
        })
        .always(function () {
            btn.prop('disabled', false).text('🔗 ATIVAR BOT (REGISTRAR WEBHOOK)');
        });
    });
    $('.test-abuseip').on('click', function (e) { 
        e.preventDefault();
        const btn = $(this);
        const val = $(".abuseipdb_value").val();
        btn.prop('disabled', true).text('Enviando...');
        $.post(ajaxurl, {
            action: 'rpmrdef_test_abuseip',
            token: val
        }) 
        .done(function (response) {

            if (response.success) {
                alert('✅ Teste realizado com sucesso.');
            } else {
                alert('❌ Chave não aceita.\nMotivo: ' + response.data.message);
            }
        })
        .fail(function () {
            alert('⚠️ Erro de comunicação AJAX com o servidor.');
        })
        .always(function () {
            btn.prop('disabled', false).text('TESTE DE CONFIGURAÇÃO ABUSE');
        });
    });
});
</script>
<script>
jQuery(function ($) {
    $('.add-whitebtn').on('click', function (e) {
        e.preventDefault();
        const btn   = $(this);
        const ip    = btn.data('ip');
        const nonce = $('input[name="rpmrdef_add_my_ip_nonce"]').val();
        const msg   = $('.mrdef-white-msg');
        if (!ip) {
            msg.html('<div class="alert alert-warning">IP inválido.</div>');
            return;
        }
        btn.prop('disabled', true).text('Adicionando...');
        msg.empty();
        $.ajax({
            url: ajaxurl,
            method: 'POST',
            dataType: 'json',
            data: {
                action: 'rpmrdef_add_my_ip_ajax',
                ip: ip,
                nonce: nonce
            }
        })
        .done(function (response) {

            if (response.success) {

                msg.html(
                    '<div class="alert alert-success">' +
                        response.data.message +
                    '</div>'
                );

                btn.text('IP já autorizado');

            } else {

                msg.html(
                    '<div class="alert alert-danger">' +
                        (response.data || 'Erro desconhecido') +
                    '</div>'
                );

                btn.prop('disabled', false).text('Adicionar IP');

            }

        })
        .fail(function (jqXHR, textStatus, errorThrown) {
            console.error('AJAX Error:', textStatus, errorThrown, jqXHR.responseText);
            msg.html(
                '<div class="alert alert-danger">' +
                    'Erro de comunicação com o servidor.' +
                '</div>'
            );
            btn.prop('disabled', false).text('Adicionar IP');
        });
    });
});
</script>
<?php
}
