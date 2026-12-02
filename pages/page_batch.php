<?php
// pages/page_batch.php
if (!defined('ABSPATH')) { exit; }

function mrdef_render_batch_logs() {
    if (!current_user_can('manage_options')) { return; }

    $logs         = mrdef_db_get_batch_logs();
    $monthly_data = mrdef_db_get_batch_logs_monthly_data();

    $categories  = array_column($monthly_data, 'month');
    $series_data = array_column($monthly_data, 'count');

    wp_enqueue_style('mrdef-admincss',                  MRDEF_PLUGIN_URL . 'assets/css/admin.css',                      [], MRDEF_VERSION);
    wp_enqueue_style('mrdef-card',                      MRDEF_PLUGIN_URL . 'assets/css/mrdef-card.css',                 ['mrdef-admincss'], MRDEF_VERSION);
    wp_enqueue_style('mrdef-bootstrap.min',             MRDEF_PLUGIN_URL . 'assets/css/externo_bootstrap.min.css',      [], '5.3.8', 'all');
    wp_enqueue_style('mrdef-dataTables.bootstrap5.min', MRDEF_PLUGIN_URL . 'assets/css/externo_dataTables.bootstrap5.min.css', [], '1.13.6', 'all');

    wp_enqueue_script('datatables-js',    MRDEF_PLUGIN_URL . 'assets/js/externo_jquery.dataTables.min.js', ['jquery'], null, true);
    wp_enqueue_script('datatables-bs-js', MRDEF_PLUGIN_URL . 'assets/js/externo_dataTables.bootstrap5.min.js', ['datatables-js'], null, true);
    wp_enqueue_script('apexcharts-js',    MRDEF_PLUGIN_URL . 'assets/js/externo_ApexCharts.js', [], null, true);
    ?>
    <div class="wp-mrdef container-fluid mt-3">
        <h1>(Batch REST e wp-admin) Detalhes e Monitoramento</h1>
        <p class="text-muted">Captura requisições POST de <code>/wp-json/batch/v1</code> e requisições não autenticadas dirigidas ao <code>wp-admin</code>. Credenciais são removidas ou omitidas antes de gravar.</p>
        <div id="mrdefBatchChart" style="height: 300px; width: 100%;"></div>

        <div class="row">
            <div class="col-12">
                <div class="card-header">Requisições capturadas</div>
                <div class="card-body table-responsive">
                    <table id="mrdefBatchTable" class="table table-striped wpipf-log-table">
                        <thead>
                            <tr>
                                <th class="col-ip">IP</th>
                                <th class="col-date">Data/Hora</th>
                                <th>Método</th>
                                <th class="col-url">URI</th>
                                <th class="col-ua">User-Agent</th>
                                <th>Detalhes</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($logs as $log): ?>
                            <tr>
                                <td><?php echo esc_html($log['ip']); ?></td>
                                <td><?php echo esc_html($log['created_at']); ?></td>
                                <td><?php echo esc_html($log['method']); ?></td>
                                <td class="text-break"><?php echo esc_html($log['uri']); ?></td>
                                <td class="text-break"><?php echo esc_html($log['user_agent']); ?></td>
                                <td>
                                    <details>
                                        <summary>Ver</summary>
                                        <strong>Cabeçalhos:</strong>
                                        <pre class="text-break" style="white-space: pre-wrap;"><?php echo esc_html($log['request_headers']); ?></pre>
                                        <strong>Corpo (mascarado):</strong>
                                        <pre class="text-break" style="white-space: pre-wrap;"><?php echo esc_html($log['post_data']); ?></pre>
                                    </details>
                                </td>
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
        $('#mrdefBatchTable').DataTable({
            pageLength: 50,
            order: [[1, 'desc']],
            language: { url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/pt-BR.json' }
        });

        var monthlyCategories = <?php echo json_encode($categories); ?>;
        var monthlySeriesData = <?php echo json_encode($series_data); ?>;

        var options = {
            chart: { type: 'line', height: 300, toolbar: { show: true } },
            series: [{ name: 'Requisições', data: monthlySeriesData }],
            xaxis: { categories: monthlyCategories, title: { text: 'Mês' } },
            yaxis: { title: { text: 'Quantidade' } },
            title: { text: 'Requisições ao Batch Endpoint por Mês', align: 'center' },
            tooltip: { y: { formatter: function (val) { return val + " requisições" } } }
        };

        if (typeof ApexCharts !== 'undefined') {
            new ApexCharts(document.querySelector("#mrdefBatchChart"), options).render();
        } else {
            console.error("ApexCharts não está carregado.");
        }
    });
    </script>
    <?php
}
