<?php
// pages/page_logs.php 
if (!defined('ABSPATH')) { exit; }

function rpmrdef_render_logs_hub(): void {
    if (!current_user_can('manage_options')) { return; }
    $reports = [
        ['mrdef-logs', 'Detalhes e Monitoramento', 'Consulte eventos de acesso, IPs, URLs e User-Agents, com tabela e gráfico mensal.', 'dashicons-chart-line'],
        ['mr-defense-batch', 'Ataques Batch REST e wp-admin', 'Revise requisições capturadas e abra os detalhes registrados de cada chamada.', 'dashicons-shield'],
        ['mrdef-bforce', 'Ataques de Força Bruta', 'Consulte tentativas de login, abra detalhes e gerencie os registros.', 'dashicons-lock'],
        ['mrdef-xmlrpc', 'Ataques XML-RPC', 'Consulte chamadas XML-RPC registradas e visualize o conteúdo capturado.', 'dashicons-code-standards'],
    ];
    ?>
    <div class="wrap mrdef-logs-hub">
        <header class="mrdef-page-hero">
            <span class="mrdef-page-eyebrow">REGISTROS E MONITORAMENTO</span>
            <h1>Logs</h1>
            <p>Escolha um relatório para consultar os eventos registrados pelo Mr Defense.</p>
        </header>
        <div class="mrdef-log-report-grid">
            <?php foreach ($reports as [$page, $title, $description, $icon]): ?>
                <section class="card">
                    <div class="card-body">
                        <span class="dashicons <?php echo esc_attr($icon); ?>" aria-hidden="true"></span>
                        <h2><?php echo esc_html($title); ?></h2>
                        <p><?php echo esc_html($description); ?></p>
                        <a class="button button-primary" href="<?php echo esc_url(admin_url('admin.php?page=' . $page)); ?>">Abrir relatório</a>
                    </div>
                </section>
            <?php endforeach; ?>
        </div>
    </div>
    <?php
}

function rpmrdef_render_logs() {
    if (!current_user_can('manage_options')) { return; }
    
    $get_log = isset($_GET['log']) ? $_GET['log'] : null;
    
    $logs = rpmrdef_db_get_logs(null,$get_log); // Mantém a chamada original para a tabela
    $monthly_data = rpmrdef_db_get_logs_monthly_data(null,$get_log); // Nova chamada para os dados do gráfico
    
    // Processa os dados para o formato ApexCharts
    $categories = array_column($monthly_data, 'month');
    $series_data = array_column($monthly_data, 'count');

    wp_enqueue_style('mrdef-admincss',                  RPMRDEF_PLUGIN_URL . 'assets/css/admin.css',                      [], RPMRDEF_VERSION);
    wp_enqueue_style('mrdef-card',                      RPMRDEF_PLUGIN_URL . 'assets/css/mrdef-card.css',                 ['mrdef-admincss'], RPMRDEF_VERSION);
    wp_enqueue_style('mrdef-bootstrap.min',             RPMRDEF_PLUGIN_URL . 'assets/css/externo_bootstrap.min.css',      [], '5.3.8', 'all');
    wp_enqueue_style('mrdef-dataTables.bootstrap5.min', RPMRDEF_PLUGIN_URL . 'assets/css/externo_dataTables.bootstrap5.min.css', [], '1.13.6', 'all');
    
    
    wp_enqueue_script('datatables-js',      RPMRDEF_PLUGIN_URL . 'assets/js/externo_jquery.dataTables.min.js', ['jquery'], null, true);
    wp_enqueue_script('datatables-bs-js',   RPMRDEF_PLUGIN_URL . 'assets/js/externo_dataTables.bootstrap5.min.js', ['datatables-js'], null, true);

    // ApexCharts (CDN) - NOVO
    wp_enqueue_script('apexcharts-js', RPMRDEF_PLUGIN_URL . 'assets/js/externo_ApexCharts.js', [], null, true);

    ?>
    <div class="wp-mrdef container-fluid mrdef-report-page">
        <header class="mrdef-report-heading"><h1>(Logs) Detalhes e Monitoramento</h1></header>
        <div id="mrdefLogRegChart" style="height: 300px; width: 100%;"></div>

        <div class="row">
            <div class="col-12"> 
                    <div class="card-header">Logs</div>
                    <div class="card-body table-responsive">
                        <table id="mrdefLogRegTable" class="table table-striped wpipf-log-table">
                            <thead>
                                <tr>
                                    <?php if(isset($_GET['log'])) echo "<th class=\"col-qty\">Qtde</th>"; ?> 
                                    <th class="col-ip">IP</th>
                                    <th class="col-date">Data/Hora</th>
                                    <th class="col-url">URL</th>
                                    <th class="col-ua">User-Agent</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($logs as $log): ?>
                                <tr>
                                <?php if(isset($_GET['log'])) echo "<td class=\"text-center\">". esc_html($log['qtde']) ."</td>"; ?>
                                    <td><?php echo esc_html($log['ipv4']); ?></td>
                                    <td><?php echo esc_html($log['data']); ?></td>
                                    <td class="text-break"><?php echo esc_html($log['r_uri']); ?></td>
                                    <td class="text-break"><?php echo esc_html($log['browser']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
        </div>
    </div>
    <script>
    jQuery(document).ready(function($){
        $('#mrdefLogRegTable').DataTable({
            pageLength: 50,
            order: [[1, 'desc']],
            language: {
                url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/pt-BR.json'
            }
        });
        
        var monthlyCategories = <?php echo json_encode($categories); ?>;
        var monthlySeriesData = <?php echo json_encode($series_data); ?>;

        var options = {
            chart: {
                type: 'line',
                height: 300,
                toolbar: {
                    show: true
                }
            },
            series: [{
                name: 'Tentativas',
                data: monthlySeriesData
            }],
            xaxis: {
                categories: monthlyCategories,
                title: {
                    text: 'Mês'
                }
            },
            yaxis: {
                title: {
                    text: 'Quantidade de Tentativas'
                }
            },
            title: {
                text: 'Logs de Força Bruta por Mês',
                align: 'center'
            },
            tooltip: {
                y: {
                    formatter: function (val) {
                        return val + " tentativas"
                    }
                }
            }
        };
        
        if (typeof ApexCharts !== 'undefined') {
            var chart = new ApexCharts(document.querySelector("#mrdefLogRegChart"), options);
            chart.render();
        } else {
            console.error("ApexCharts não está carregado. Verifique o enfileiramento do script.");
        } 
    });
    </script>
    <?php
}
