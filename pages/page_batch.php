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
    wp_enqueue_script('mrdef-bootstrap-modal', MRDEF_PLUGIN_URL . 'assets/js/bootstrap.bundle.min.js', ['jquery'], MRDEF_VERSION, true);
    ?>
    <div class="wp-mrdef container-fluid mt-3">
        <h1>(Batch REST e wp-admin) Detalhes e Monitoramento</h1>
        <p class="text-muted">Captura requisições POST de <code>/wp-json/batch/v1</code> e requisições não autenticadas dirigidas ao <code>wp-admin</code>. O corpo é armazenado sem mascaramento, até o limite de 1 MB por requisição.</p>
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
                                <th class="col-ua">User-Agent</th>
                                <th>Ação</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($logs as $log): ?>
                            <tr>
                                <td><?php echo esc_html($log['ip']); ?></td>
                                <td><?php echo esc_html($log['created_at']); ?></td>
                                <td><?php echo esc_html($log['method']); ?></td>
                                <td class="text-break"><?php echo esc_html($log['user_agent']); ?></td>
                                <td><button type="button" class="button button-secondary mrdef-batch-view" data-id="<?php echo (int) $log['id']; ?>">Ver</button></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="mrdefBatchDetailsModal" tabindex="-1" aria-labelledby="mrdefBatchDetailsTitle" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="mrdefBatchDetailsTitle">Detalhes da requisição</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body">
                    <table class="table table-sm table-bordered">
                        <tbody>
                            <tr><th scope="row">ID</th><td id="mrdefBatchDetailId"></td></tr>
                            <tr><th scope="row">IP</th><td id="mrdefBatchDetailIp"></td></tr>
                            <tr><th scope="row">Data/Hora</th><td id="mrdefBatchDetailCreated"></td></tr>
                            <tr><th scope="row">Método</th><td id="mrdefBatchDetailMethod"></td></tr>
                            <tr><th scope="row">URI</th><td id="mrdefBatchDetailUri" class="text-break"></td></tr>
                            <tr><th scope="row">User-Agent</th><td id="mrdefBatchDetailAgent" class="text-break"></td></tr>
                            <tr><th scope="row">Referer</th><td id="mrdefBatchDetailReferer" class="text-break"></td></tr>
                            <tr><th scope="row">Content-Type</th><td id="mrdefBatchDetailContentType"></td></tr>
                            <tr><th scope="row">CONTENT_LENGTH declarado (bytes do corpo)</th><td id="mrdefBatchDetailLength"></td></tr>
                            <tr><th scope="row">Bytes capturados</th><td id="mrdefBatchDetailCapturedLength"></td></tr>
                            <tr><th scope="row">Captura completa</th><td id="mrdefBatchDetailBodyStatus"></td></tr>
                            <tr><th scope="row">Cabeçalhos</th><td><pre id="mrdefBatchDetailHeaders" class="text-break mb-0" style="white-space: pre-wrap;"></pre></td></tr>
                            <tr><th scope="row">Corpo original registrado</th><td><pre id="mrdefBatchDetailBody" class="text-break mb-0" style="white-space: pre-wrap;"></pre></td></tr>
                        </tbody>
                    </table>
                </div>
                <div class="modal-footer"><button type="button" class="button" data-bs-dismiss="modal">Fechar</button></div>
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

        $('#mrdefBatchTable').on('click', '.mrdef-batch-view', function () {
            const button = $(this);
            button.prop('disabled', true);
            $.post(ajaxurl, {
                action: 'mrdef_batch_view_log',
                nonce: '<?php echo esc_js(wp_create_nonce('mrdef_batch_view_log')); ?>',
                id: button.data('id')
            }).done(function (response) {
                if (!response || !response.success) {
                    window.alert(response && response.data ? response.data : 'Não foi possível carregar os detalhes.');
                    return;
                }

                const details = response.data;
                $('#mrdefBatchDetailId').text(details.id || '');
                $('#mrdefBatchDetailIp').text(details.ip || '');
                $('#mrdefBatchDetailCreated').text(details.created_at || '');
                $('#mrdefBatchDetailMethod').text(details.method || '');
                $('#mrdefBatchDetailUri').text(details.uri || '');
                $('#mrdefBatchDetailAgent').text(details.user_agent || '');
                $('#mrdefBatchDetailReferer').text(details.referer || '');
                $('#mrdefBatchDetailContentType').text(details.content_type || '');
                $('#mrdefBatchDetailLength').text(details.content_length || '0');
                const capturedBytes = Number(details.captured_body_bytes || 0);
                const declaredBytes = Number(details.content_length || 0);
                $('#mrdefBatchDetailCapturedLength').text(capturedBytes);
                let bodyStatus;
                if (details.legacy_body_was_processed) {
                    bodyStatus = 'Este registro é de uma captura antiga: o corpo original já havia sido convertido para parsed e não pode ser recuperado. Novas capturas armazenam o corpo bruto.';
                } else if (Number(details.body_truncated) === 1) {
                    bodyStatus = 'Não — captura limitada a 1 MB. CONTENT_LENGTH declarado: ' + declaredBytes + ' bytes; capturado: ' + capturedBytes + ' bytes.';
                } else if (declaredBytes === 0 && capturedBytes > 0) {
                    bodyStatus = 'Sem CONTENT_LENGTH declarado; ' + capturedBytes + ' bytes capturados.';
                } else {
                    bodyStatus = declaredBytes === capturedBytes ? 'Sim' : 'Não — CONTENT_LENGTH declarado: ' + declaredBytes + ' bytes; capturado: ' + capturedBytes + ' bytes.';
                }
                $('#mrdefBatchDetailBodyStatus').text(bodyStatus);
                $('#mrdefBatchDetailHeaders').text(details.request_headers || '{}');
                $('#mrdefBatchDetailBody').text(details.post_data || '{}');

                const modalElement = document.getElementById('mrdefBatchDetailsModal');
                bootstrap.Modal.getOrCreateInstance(modalElement).show();
            }).fail(function () {
                window.alert('Erro ao consultar os detalhes do registro.');
            }).always(function () {
                button.prop('disabled', false);
            });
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
