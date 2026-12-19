<?php
// Documentação da área administrativa do Mr Defense.
if (!defined('ABSPATH')) { exit; }

function rpmrdef_render_support_page(): void {
    if (!current_user_can('manage_options')) { return; }

    wp_enqueue_style('mrdef-admincss', RPMRDEF_PLUGIN_URL . 'assets/css/admin.css', [], RPMRDEF_VERSION);
    wp_enqueue_style('mrdef-card', RPMRDEF_PLUGIN_URL . 'assets/css/mrdef-card.css', ['mrdef-admincss'], RPMRDEF_VERSION);

    $admin_page = static function (string $slug): string {
        return esc_url(admin_url('admin.php?page=' . rawurlencode($slug)));
    };
    ?>
    <div class="wrap mrdef-support">
        <header class="mrdef-support-hero">
            <div>
                <span class="mrdef-support-eyebrow">CENTRAL DE AJUDA</span>
                <h1>Mr Defense</h1>
                <p>Guia das páginas, configurações, ações e comandos disponíveis no plugin.</p>
            </div>
            <label class="mrdef-support-search" for="mrdefSupportSearch">
                <span aria-hidden="true">⌕</span>
                <input type="search" id="mrdefSupportSearch" placeholder="Buscar por página, opção ou comando…" autocomplete="off">
            </label>
        </header>

        <div class="mrdef-support-notice">
            <strong>Primeiros passos</strong>
            <p>Após a instalação, confira as credenciais e opções em <a href="<?php echo $admin_page('mrdef-settings'); ?>">Configurações</a>. A proteção geral começa desativada; ative-a somente depois de revisar o acesso à sua própria instalação e cadastrar seu IP na whitelist quando necessário.</p>
        </div>

        <nav class="mrdef-support-links" aria-label="Acesso rápido às páginas do Mr Defense">
            <a href="<?php echo $admin_page('mr-defense'); ?>"><span>▦</span><strong>Painel</strong><small>Visão geral</small></a>
            <a href="<?php echo $admin_page('mrdef-access-control'); ?>"><span>⌖</span><strong>Controle de Acesso</strong><small>IPs e links</small></a>
            <a href="<?php echo $admin_page('mrdef-settings'); ?>"><span>⚙</span><strong>Configurações</strong><small>Proteções e integrações</small></a>
            <a href="<?php echo $admin_page('mrdef-logs'); ?>"><span>▤</span><strong>Logs</strong><small>Eventos e monitoramento</small></a>
            <a href="<?php echo $admin_page('mrdef-messages'); ?>"><span>✉</span><strong>Mensagens</strong><small>Textos de alertas e bloqueio</small></a>
            <a href="<?php echo $admin_page('mrdef-block-pages'); ?>"><span>▧</span><strong>Páginas de bloqueio</strong><small>Respostas HTTP</small></a>
        </nav>

        <p class="mrdef-support-results" id="mrdefSupportResults" aria-live="polite"></p>

        <main class="mrdef-support-sections">
            <details class="mrdef-support-section" open>
                <summary><span class="mrdef-support-icon">▦</span><span><strong>Painel</strong><small>Indicadores e atividade recente</small></span></summary>
                <div class="mrdef-support-content">
                    <p>O Painel reúne os totais de acessos registrados, IPs distintos, tentativas de força bruta e navegadores, além de gráficos e registros recentes. Use-o para acompanhar tendências; abra as páginas de logs para consultar os detalhes de cada evento.</p>
                    <a class="mrdef-support-button" href="<?php echo $admin_page('mr-defense'); ?>">Abrir Painel</a>
                </div>
            </details>

            <details class="mrdef-support-section">
                <summary><span class="mrdef-support-icon">⌖</span><span><strong>Controle de Acesso</strong><small>Whitelist, blacklist, IPs, ranges, CIDR e links</small></span></summary>
                <div class="mrdef-support-content">
                    <p>A ordem de decisão exibida na página é <strong>Whitelist (permitir) → Blacklist (bloquear) → padrão (bloquear)</strong>. Cadastre exceções na whitelist antes de ativar regras restritivas para evitar perder acesso administrativo.</p>
                    <div class="mrdef-support-grid">
                        <article><h3>Adicionar IP</h3><p>Informe um endereço IPv4 ou IPv6, um intervalo ou uma rede CIDR e escolha a whitelist (permitir) ou a blacklist (bloquear).</p><p class="mrdef-support-example"><code>192.0.2.10</code><code>192.0.2.10-192.0.2.20</code><code>192.0.2.0/24</code></p></article>
                        <article><h3>Consultar CIDR e range</h3><p>Os formulários de consulta tentam descobrir informações do bloco/rede e podem preencher os campos de IP. Dependem de acesso à internet e do serviço externo de consulta; valide o resultado antes de adicionar.</p></article>
                        <article><h3>Adicionar link</h3><p>Adicione um domínio, URL ou caminho à lista liberada ou proibida. Use os quadros “Adicionar Link Liberado” e “Adicionar Link Proibido”.</p><p class="mrdef-support-example"><code>exemplo.com</code><code>https://exemplo.com/pagina</code></p></article>
                        <article><h3>Remover entradas</h3><p>Os botões “Remover” excluem IPs e links das listas. A exclusão de IP pede confirmação e apresenta o resultado em uma janela modal.</p></article>
                    </div>
                    <a class="mrdef-support-button" href="<?php echo $admin_page('mrdef-access-control'); ?>">Abrir Controle de Acesso</a>
                </div>
            </details>

            <details class="mrdef-support-section">
                <summary><span class="mrdef-support-icon">⚙</span><span><strong>Configurações</strong><small>Proteções, autenticação, integrações e opções avançadas</small></span></summary>
                <div class="mrdef-support-content">
                    <h3>Proteções</h3>
                    <ul class="mrdef-support-list">
                        <li><strong>Ativar Proteção:</strong> liga ou desliga a proteção geral do plugin.</li>
                        <li><strong>Ativar Autenticação:</strong> ativa o código de autenticação em duas etapas no login. Para ativar, valide ID e Token na aba Telegram pelo botão de teste e preencha o ID e o Token da aba 2FA.</li>
                        <li><strong>Alertas via Telegram:</strong> habilita notificações do plugin no chat configurado.</li>
                        <li><strong>Bloquear Heurística:</strong> inspeciona requisições em busca de padrões associados a SQLi, XSS, traversal, arquivos sensíveis e ferramentas de varredura.</li>
                        <li><strong>Bloquear VPN:</strong> aplica a verificação de VPN/proxy conforme a integração e as opções disponíveis.</li>
                        <li><strong>Filtrar User-Agent:</strong> aplica o filtro de agentes de navegação e ferramentas conhecido pelo plugin.</li>
                        <li><strong>Habilitar Reputação:</strong> ativa as verificações de reputação de IP configuradas com AbuseIPDB.</li>
                        <li><strong>Proteger XSS:</strong> habilita a proteção correspondente contra padrões de XSS.</li>
                        <li><strong>Proteger wp-admin / admin-ajax:</strong> habilita as regras correspondentes para esses pontos de acesso. Confira sua whitelist antes de ativá-las.</li>
                        <li><strong>Falhas de login:</strong> são registradas automaticamente na página de Força Bruta. Senhas não são armazenadas; o registro continua disponível com a proteção geral desligada.</li>
                        <li><strong>Somente Residência:</strong> restringe acessos conforme os dados residenciais/geográficos disponíveis e as integrações configuradas.</li>
                    </ul>

                    <h3>Avançado</h3>
                    <div class="mrdef-support-callout"><strong>Modo de Bloqueio</strong><p>A intenção é definir a política geral de acesso: todos, IPs não sinalizados pelo AbuseIPDB ou somente a whitelist. No código atual, esta opção é salva, mas ainda não altera as decisões de bloqueio.</p></div>
                    <div class="mrdef-support-callout"><strong>Nível de Heurística</strong><p>Ajusta a sensibilidade das regras heurísticas. Níveis mais altos identificam mais padrões suspeitos e podem gerar mais falsos positivos.</p></div>
                    <div class="mrdef-support-callout"><strong>Tamanho do User-Agent</strong><p>Foi planejado para limitar o tamanho do User-Agent. Atualmente o valor é salvo, mas não é consultado pelas regras de filtragem.</p></div>
                    <div class="mrdef-support-callout"><strong>Tipo de Log</strong><p>Foi planejado para controlar o detalhe dos logs. Atualmente a opção é salva, mas não altera o conteúdo registrado.</p></div>
                    <div class="mrdef-support-callout"><strong>IPs de proxies confiáveis</strong><p>Informe os endereços dos proxies reversos que ficam à frente do WordPress. Cabeçalhos encaminhados para identificar o IP real só devem ser aceitos quando a conexão vem de um proxy cadastrado. Deixe vazio se o servidor recebe conexões diretamente.</p></div>

                    <h3>Web Hooks</h3>
                    <ul class="mrdef-support-list">
                        <li><strong>Telegram:</strong> preencha Chat ID e Token. “Teste de envio de mensagem” confirma se o bot consegue enviar uma mensagem ao chat; “Ativar Bot” registra o webhook usado para receber comandos. Depois do cadastro, envie <code>/painel</code> ao bot.</li>
                        <li><strong>2FA:</strong> configure um bot e Chat ID para enviar os códigos de login. Pode usar um bot separado. A autenticação só pode ser ligada quando os campos estão preenchidos e o bot principal foi validado.</li>
                        <li><strong>GEO IP:</strong> informe o token do serviço de geolocalização e use o botão de teste para verificar a integração.</li>
                        <li><strong>AbuseIP:</strong> informe o token e o limite de reputação. A opção de registrar IPs controla o registro dos endereços sinalizados, conforme a integração.</li>
                    </ul>
                    <p>Salve as configurações para aplicar as alterações. O botão “Adicionar à Whitelist” cadastra o IP atual do administrador.</p>
                    <a class="mrdef-support-button" href="<?php echo $admin_page('mrdef-settings'); ?>">Abrir Configurações</a>
                </div>
            </details>

            <details class="mrdef-support-section">
                <summary><span class="mrdef-support-icon">▤</span><span><strong>Logs e monitoramento</strong><small>Detalhes, força bruta, Batch REST, wp-admin e XML-RPC</small></span></summary>
                <div class="mrdef-support-content">
                    <div class="mrdef-support-grid">
                        <article><h3>Detalhes e Monitoramento</h3><p>Mostra IP, data/hora, URL e User-Agent dos acessos registrados, com gráfico mensal, paginação e ordenação da tabela.</p><a href="<?php echo $admin_page('mrdef-logs'); ?>">Abrir logs</a></article>
                        <article><h3>Ataques de Força Bruta</h3><p>Lista tentativas de login registradas, com IP, horário, URL, usuário, motivo e ações para ver detalhes ou excluir um registro. Trate esses dados como sensíveis.</p><a href="<?php echo $admin_page('mrdef-bforce'); ?>">Abrir força bruta</a></article>
                        <article><h3>Batch REST e wp-admin</h3><p>Mostra requisições POST em <code>/wp-json/batch/v1</code> e requisições não autenticadas dirigidas ao <code>wp-admin</code>. “Ver” abre os metadados, cabeçalhos e corpo capturado. O corpo é armazenado sem mascaramento, com limite de captura de 1 MB por requisição.</p><a href="<?php echo $admin_page('mr-defense-batch'); ?>">Abrir Batch REST e wp-admin</a></article>
                        <article><h3>Ataques XML-RPC</h3><p>Lista requisições XML-RPC com IP, horário, método, URL, content type, tamanho e User-Agent. “Visualizar” abre o conteúdo POST capturado.</p><a href="<?php echo $admin_page('mrdef-xmlrpc'); ?>">Abrir XML-RPC</a></article>
                    </div>
                    <p>Os dados dependem dos eventos que ocorreram e das opções de proteção/registro habilitadas. Use as tabelas para abrir detalhes e gráficos para comparar períodos.</p>
                </div>
            </details>

            <details class="mrdef-support-section">
                <summary><span class="mrdef-support-icon">✉</span><span><strong>Mensagens</strong><small>Personalize alertas do Telegram e páginas web</small></span></summary>
                <div class="mrdef-support-content">
                    <p>Esta tela permite definir textos específicos por tipo de evento, separados entre Telegram e resposta exibida no site. Se um campo específico ficar vazio, será usada a mensagem geral correspondente.</p>
                    <p>Placeholders disponíveis: <code>{ip}</code>, <code>{reason}</code>, <code>{url}</code>, <code>{date}</code> e <code>{type}</code>. O template geral do Telegram também aceita <code>{message}</code>.</p>
                    <p>Use “Salvar mensagens” para gravar as alterações. Se as mensagens específicas não tiverem um placeholder, o texto será exibido sem aquele dado.</p>
                    <a class="mrdef-support-button" href="<?php echo $admin_page('mrdef-messages'); ?>">Abrir Mensagens</a>
                </div>
            </details>

            <details class="mrdef-support-section">
                <summary><span class="mrdef-support-icon">▧</span><span><strong>Páginas de bloqueio HTTP</strong><small>Visualize, edite, exclua ou restaure páginas de erro</small></span></summary>
                <div class="mrdef-support-content">
                    <p>A tabela lista os códigos HTTP disponíveis e o estado do respectivo arquivo. Use “Visualizar” para abrir uma prévia isolada e “Editar” para alterar o HTML. A edição aceita até 128 KiB e recusa PHP, scripts, formulários, campos de entrada, handlers inline e alguns outros elementos executáveis.</p>
                    <p>Marque um ou mais códigos e escolha <strong>Excluir</strong> para remover personalizações ou <strong>Restaurar modelo padrão</strong> para copiar o modelo do plugin. Uma página personalizada ausente pode fazer o site usar o modelo padrão.</p>
                    <a class="mrdef-support-button" href="<?php echo $admin_page('mrdef-block-pages'); ?>">Abrir Páginas de bloqueio</a>
                </div>
            </details>

            <details class="mrdef-support-section">
                <summary><span class="mrdef-support-icon">◉</span><span><strong>Bot do Telegram: comandos</strong><small>Consultas, listas, cadastro e controles</small></span></summary>
                <div class="mrdef-support-content">
                    <p>Cadastre o webhook em Configurações e use o bot associado. Comandos administrativos exigem que o usuário/chat esteja autorizado no plugin. Envie <code>/start</code> ou <code>/help</code> para ver a lista de comandos do bot.</p>
                    <div class="mrdef-support-commands">
                        <div><code>/start</code><span>Saudação e lista de comandos.</span></div>
                        <div><code>/help</code><span>Mostra a ajuda do bot.</span></div>
                        <div><code>/painel</code><span>Exibe os botões para ligar/desligar as proteções.</span></div>
                        <div><code>/ips_liberados</code><span>Lista os IPs da whitelist; permite remover uma entrada pela ação correspondente.</span></div>
                        <div><code>/ips_bloqueados</code><span>Lista os IPs da blacklist; permite remover uma entrada pela ação correspondente.</span></div>
                        <div><code>/links_liberados</code><span>Lista os links da whitelist.</span></div>
                        <div><code>/links_bloqueados</code><span>Lista os links da blacklist.</span></div>
                        <div><code>/add_ip 192.0.2.10 white</code><span>Adiciona um IP individual à whitelist. Troque <code>white</code> por <code>black</code> para a blacklist.</span></div>
                        <div><code>/add_link exemplo.com white</code><span>Adiciona um domínio ou caminho à whitelist; use <code>black</code> para a blacklist.</span></div>
                        <div><code>/batch</code><span>Conta registros Batch REST e requisições não autenticadas ao wp-admin.</span></div>
                        <div><code>/ultimos_ataques</code><span>Mostra as cinco tentativas mais recentes de Batch REST/wp-admin.</span></div>
                        <div><code>/bruteforce</code><span>Mostra o total de tentativas de força bruta registradas.</span></div>
                        <div><code>/xmlrpc</code><span>Mostra o total de tentativas XML-RPC registradas.</span></div>
                        <div><code>/status</code><span>Resume IPs e navegadores distintos por mês nos últimos três meses.</span></div>
                        <div><code>/canais</code><span>Lista os canais cadastrados no bot; comando administrativo.</span></div>
                    </div>
                    <p><strong>Exemplos:</strong> <code>/add_ip 192.0.2.10 black</code> e <code>/add_link https://exemplo.com/pasta white</code>. O comando aceita IP individual, não faixas nem CIDR. Para entradas inválidas ou comandos desconhecidos, use <code>/help</code>.</p>
                </div>
            </details>

            <details class="mrdef-support-section">
                <summary><span class="mrdef-support-icon">?</span><span><strong>Problemas comuns</strong><small>Conectividade, acesso, dados e integrações</small></span></summary>
                <div class="mrdef-support-content">
                    <ul class="mrdef-support-list">
                        <li><strong>Não consigo acessar o wp-admin:</strong> confira a whitelist e o IP público atual. Se há proxy reverso, configure somente os IPs confiáveis em Configurações.</li>
                        <li><strong>O teste do Telegram falha:</strong> confira o Token, Chat ID, se o bot iniciou uma conversa com o usuário/canal e se o servidor pode acessar <code>api.telegram.org</code>.</li>
                        <li><strong>O bot não recebe comandos:</strong> confirme o registro do webhook, o HTTPS público do site e a autorização do usuário/chat.</li>
                        <li><strong>O 2FA não é ativado:</strong> valide o bot principal pelo teste de envio, preencha os dois campos da aba 2FA e salve as configurações.</li>
                        <li><strong>As listas ou gráficos estão vazios:</strong> podem ainda não existir eventos; confira se a proteção correspondente está habilitada e tente novamente após novas requisições.</li>
                        <li><strong>As consultas de CIDR/range falham:</strong> confira a conectividade de saída do servidor e valide os dados manualmente; a consulta usa um serviço externo.</li>
                    </ul>
                </div>
            </details>
        </main>
        <footer class="mrdef-support-footer">Mr Defense · Documentação administrativa</footer>
    </div>

    <script>
    jQuery(function ($) {
        const $search = $('#mrdefSupportSearch');
        const $sections = $('.mrdef-support-section');
        const $results = $('#mrdefSupportResults');
        $search.on('input', function () {
            const query = String($(this).val() || '').trim().toLocaleLowerCase();
            let visible = 0;
            $sections.each(function () {
                const matches = !query || $(this).text().toLocaleLowerCase().includes(query);
                $(this).toggle(matches);
                if (matches) {
                    visible++;
                    if (query) this.open = true;
                }
            });
            $results.text(query ? (visible ? visible + ' seção(ões) encontrada(s).' : 'Nenhuma seção encontrada.') : '');
        });
    });
    </script>
    <?php
}
