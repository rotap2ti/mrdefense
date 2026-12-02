<?php 
// /includes/admin/support.php
function mrdef_render_support_page() {

    if (!current_user_can('manage_options')) {
        return;
    }
    
    wp_enqueue_style('mrdef-admincss',                  MRDEF_PLUGIN_URL . 'assets/css/admin.css',                      [], MRDEF_VERSION);
    wp_enqueue_style('mrdef-card',                      MRDEF_PLUGIN_URL . 'assets/css/mrdef-card.css',                 ['mrdef-admincss'], MRDEF_VERSION);
    wp_enqueue_style('mrdef-bootstrap.min',             MRDEF_PLUGIN_URL . 'assets/css/externo_bootstrap.min.css',      [], '5.3.8', 'all');
//    wp_enqueue_style('mrdef-dataTables.bootstrap5.min', MRDEF_PLUGIN_URL . 'assets/css/externo_dataTables.bootstrap5.min.css', [], '1.13.6', 'all');
    
    
//    wp_enqueue_script('datatables-js',      MRDEF_PLUGIN_URL . 'assets/js/externo_jquery.dataTables.min.js', ['jquery'], null, true);
//    wp_enqueue_script('datatables-bs-js',   MRDEF_PLUGIN_URL . 'assets/js/externo_dataTables.bootstrap5.min.js', ['datatables-js'], null, true);

    // ApexCharts (CDN) - NOVO
//    wp_enqueue_script('apexcharts-js', MRDEF_PLUGIN_URL . 'assets/js/externo_ApexCharts.js', [], null, true);
    ?>

    <div class="wp-mrdef mrdef-support-doc">
        <div class="container-fluid">


            <div class="row">
                <div class="col-lg-12 col-sm-12 pe-4">
                    <h1 class="pull-left">📘 Documentação – Mr Defense</h1> <input type="text" id="mrdef-doc-search" class="regular-text pull-right align-middle" placeholder="Buscar na documentação...">
            </div>
            <br>
            <div class="col-lg-12 col-sm-12 pe-4">
            <p class="description"> Utilize a busca ao lado ou navegue pelos tópicos para aprender a configurar e operar o plugin com segurança. </p>
            <!-- BUSCA RÁPIDA -->
            <hr>
            <div class="mrdef-doc-accordion">

            <?php echo do_shortcode('
            [mrdef_help id="instalacao" title="📦 Mr Defense"]
            O objertivo principal do plugin Mr Defense, é a mitigação de ataques e logs de acompanhamento.
            Para não haver logs desnecessários o plugin Mr Defense, se encontra desabilitado após a instalação, e só pode ser habilitado no menu "Configurações".
            
            [/mrdef_help]

            [mrdef_help id="configuracoes" title="⚙️ Configurações"]
             
<br>
<table class="table table-secondary table-hover">

<tr><td>✔️ Ativar Proteção </td>       <td> &nbsp; Habilita ou desabilita todos os recursos do plugin Mr Defense </td></tr>
<tr><td>✔️ Alertas via Telegram </td>  <td> &nbsp; Avisa sobre bloqueios em páginas protegidas, reputação acima do definido</td></tr>
<tr><td>✔️ Bloquear Heuristica </td>   <td> &nbsp; Códigos como &lt;script type="javascript">, sql inject, entre outros que podem ser utilizados via url, são filtrados inibindo diversos tipos de ataque.</td></tr>
<tr><td>✔️ Bloquear VPN </td>          <td> &nbsp; Para filtrar acesso a usuários legitimos, valida se o navegador está sendo utilizado através de uma VPN, Proxy, Onion ou outros méritos de acesso.</td></tr>
<tr><td>✔️ Filtrar User-Agent </td>    <td> &nbsp; Restringe o acesso para nome de navegadores legitimos ou por quantidade de caracteres definidas.</td></tr>
<tr><td>✔️ Habilitar Reputação </td>   <td> &nbsp; IPs denunciados pela comunidade AbuseIP, </td></tr>
<tr><td>✔️ Proteger XSS </td>          <td> &nbsp; Assim como a heuristica, ataques via XSS podem se utilizar URL, arquivos desatualizados ou vulneráveis.</td></tr>
<tr><td>✔️ Proteger wp-admin </td>     <td> &nbsp; O acesso ao wp-login será consedido somente a IPs que estiverem registrados na WhiteList</td></tr>
<tr><td>✔️ Proteger admin-ajax </td>   <td> &nbsp; A execução do admin-ajax será consedido somente a IPs que estiverem registrados na WhiteList</td></tr>
<tr><td>✔️ Registrar Brute-Force </td> <td> &nbsp; Salva dados quanto a tentativas de brute-force, sendo usuário, senha, solicitação e lembrar senha e outros componentes</td></tr>
<tr><td>✔️ Somente Residencia</td>     <td> &nbsp; Habilita acesso ao site pelo TimeZone, ISP, Estado ou Pais </td></tr>
</table>            
            [/mrdef_help]

            [mrdef_help id="heuristicas" title="🧠 Heurísticas de Segurança"]
            Detecta SQLi, XSS, scanners, path traversal e comportamento automatizado.
            [/mrdef_help]

            [mrdef_help id="bloqueio-ip" title="🚫 Bloqueio por IP / Range / CIDR"]
            O bloqueio ou liberação por ip ocorre das seguintes formas de inclusão
            <ul>
            <li>
            <table>
                <tr><td>Direto</td><td>192.168.1.10</td></tr>
                <tr><td>Range</td><td>192.168.1.1 - 192.168.1.255</td></tr>
                <tr><td>CIDR</td><td>10.0.0.0/24</td></tr>
            </table>
</li>
</ul>

            [/mrdef_help]

            [mrdef_help id="telegram" title="🔔 Notificações via Telegram"]
            Configure Token e Chat ID para receber alertas em tempo real.
            [/mrdef_help]

            [mrdef_help id="logs" title="📊 Logs e Auditoria"]
            Visualize eventos de segurança e tentativas de força bruta.
            [/mrdef_help]

            [mrdef_help id="faq" title="❓ Problemas Comuns"]
            Verifique HTTPS, cURL ativo e permissões do administrador.
            [/mrdef_help]
            '); ?>

        </div>

        </div>
        </div>

        </div>
    </div>

    <!-- INTERATIVIDADE -->
    <script>
    jQuery(function ($) {

        // Busca rápida
        $('#mrdef-doc-search').on('keyup', function () {
            const val = $(this).val().toLowerCase();

            $('.mrdef-doc-block').each(function () {
                const text = $(this).text().toLowerCase();
                $(this).toggle(text.indexOf(val) !== -1);
            });
        });

        // Accordion simples
        $('.mrdef-doc-block h3').on('click', function () {
            $(this).next('.mrdef-doc-content').slideToggle();
        });

        // Abre automaticamente se vier por âncora
        if (window.location.hash) {
            const target = $(window.location.hash);
            if (target.length) {
                target.find('.mrdef-doc-content').show();
                $('html, body').animate({
                    scrollTop: target.offset().top - 50
                }, 400);
            }
        }
    });
    </script>

    <?php
}
