<?php
// includes/admin/bforce.php  
if (!defined('ABSPATH')) { exit; }

function rpmrdef_render_bforce() {
    if (!current_user_can('manage_options')) { return; }

    $logs = rpmrdef_db_get_bforce(); // Mantém a chamada original para a tabela
    $monthly_data = rpmrdef_db_get_bforce_monthly_data(); // Nova chamada para os dados do gráfico
    
    // Processa os dados para o formato ApexCharts 
    $categories = array_column($monthly_data, 'month');
    $series_data = array_column($monthly_data, 'count');

    // --- ENFILEIRAMENTO DE SCRIPTS PARA DATATABLES E APEXCHARTS ---

/*    // DataTables (CDN)
    wp_enqueue_style('datatables-css', 'https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css', [], null);
    wp_enqueue_script('datatables-js', 'https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js', ['jquery'], null, true);
    wp_enqueue_script('datatables-bs-js', 'https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js', ['datatables-js'], null, true);

    // ApexCharts (CDN) - NOVO
    wp_enqueue_script('apexcharts-js', 'https://cdn.jsdelivr.net/npm/apexcharts', [], null, true);
*/

    wp_enqueue_style('mrdef-admincss',                  RPMRDEF_PLUGIN_URL . 'assets/css/admin.css',                      [], RPMRDEF_VERSION);
    wp_enqueue_style('mrdef-card',                      RPMRDEF_PLUGIN_URL . 'assets/css/mrdef-card.css',                 ['mrdef-admincss'], RPMRDEF_VERSION);
    wp_enqueue_style('mrdef-bootstrap.min',             RPMRDEF_PLUGIN_URL . 'assets/css/externo_bootstrap.min.css',      [], '5.3.8', 'all');
    wp_enqueue_style('mrdef-dataTables.bootstrap5.min', RPMRDEF_PLUGIN_URL . 'assets/css/externo_dataTables.bootstrap5.min.css', [], '1.13.6', 'all');
    wp_enqueue_style('mrdef-fontawesome.min',           RPMRDEF_PLUGIN_URL . 'assets/css/externo_fontawesome.css',        [], '4.7.0', 'all');
    
    
    wp_enqueue_script('datatables-js',      RPMRDEF_PLUGIN_URL . 'assets/js/externo_jquery.dataTables.min.js', ['jquery'], null, true);
    wp_enqueue_script('datatables-bs-js',   RPMRDEF_PLUGIN_URL . 'assets/js/externo_dataTables.bootstrap5.min.js', ['datatables-js'], null, true);

    // ApexCharts (CDN) - NOVO
    wp_enqueue_script('apexcharts-js', RPMRDEF_PLUGIN_URL . 'assets/js/externo_ApexCharts.js', [], null, true);


    ?>  

    <div class="wp-mrdef container-fluid mrdef-report-page">
        <header class="mrdef-report-heading"><h1>(Logs) Força Bruta</h1></header>

        <div class="row" style="height: 300px; width: 100%;">
            <div class="col-lg-12 col-md-12">
                <div id="ChartBForce" ></div>
            </div>
        </div>

        <div class="row" style="width:100%">
            <div class="col-lg-12 col-md-12">
                <div class="card-header">Logs</div>
                <div class="card-body table-responsive">
                    <table id="mrdefBForceTable" class="table table-striped">
                        <thead>
                            <tr>
                                <th>IP</th>
                                <th>Data/Hora</th>
                                <th>URL</th>
                                <th>User</th>
                                <!-- th>Passwd</th -->
                                <th>Motivo</th>
                                <th>Ação</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($logs as $log): ?>
                            <tr>
                                <td><?php echo esc_html($log->ip); ?></td>
                                <td class="text-break"><?php echo esc_html($log->data); ?></td>
                                <td class="no-break"><?php echo esc_html($log->url); ?></td>
                                <td><?php echo esc_html($log->log); ?></td>
                                <!-- td><?php echo esc_html($log->pwd); ?></td -->
                                <td class="text-break"><?php echo esc_html($log->reason); ?></td>

                                <td class="text-center">
                                    <i class="fa fa-trash-o text-danger mrdef-delete"
                                       data-id="<?php echo esc_attr($log->id); ?>"
                                       data-bs-toggle="tooltip"
                                       title="Excluir"></i>
                                
                                    &nbsp;&nbsp;&nbsp;
                                
                                    <i class="fa fa-eye mrdef-viewer"
                                       data-id="<?php echo esc_attr($log->id); ?>"
                                       data-bs-toggle="tooltip"
                                       title="<?php echo esc_attr($log->pwd); ?>"></i>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>  

    <!-- MODAL VIEWER -->
    <div class="modal fade" id="mrdefViewerModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Detalhes do Log</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="mrdefViewerContent"></div>
            </div>
        </div>
    </div>
    
    <!-- MODAL DELETE -->
    <div class="modal fade" id="mrdefDeleteModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Confirmação</h5>
                </div>
                <div class="modal-body"> Deseja realmente excluir este registro? </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-danger" id="mrdefConfirmDelete">Excluir</button>
                </div>
            </div>
        </div>
    </div>
    <script>
    jQuery(document).ready(function($){
    
        const nonce = '<?php echo wp_create_nonce('rpmrdef_bforce_nonce'); ?>';
        let deleteId = null;
    
        // Tooltips
        $('[data-bs-toggle="tooltip"]').tooltip();
    
        // VIEWER
        $('#mrdefBForceTable').on('click', '.mrdef-viewer', function () {
    
            const id = $(this).data('id');
    
            $.post(ajaxurl, {
                action: 'rpmrdef_view_log',
                id: id,
                nonce: nonce
            }, function (response) {
    
                if (response.success) {
                    $('#mrdefViewerContent').html(response.data);
                    new bootstrap.Modal('#mrdefViewerModal').show();
                } else {
                    alert(response.data);
                }
            });
        });
    
        // DELETE – abre modal
        $('#mrdefBForceTable').on('click', '.mrdef-delete', function () {
            deleteId = $(this).data('id');
            new bootstrap.Modal('#mrdefDeleteModal').show();
        });
    
        // CONFIRM DELETE
        $('#mrdefConfirmDelete').on('click', function () {
    
            $.post(ajaxurl, {
                action: 'rpmrdef_soft_delete',
                id: deleteId,
                nonce: nonce
            }, function (response) {
    
                if (response.success) {
                    location.reload();
                } else {
                    alert(response.data);
                }
            });
        });
    
    });
    </script>

    <script>
    jQuery(document).ready(function($){
        $('#mrdefBForceTable').DataTable({
            pageLength: 25,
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

        // Renderiza o gráfico na div com ID 'ChartBForce'
        if (typeof ApexCharts !== 'undefined') {
            var chart = new ApexCharts(document.querySelector("#ChartBForce"), options);
            chart.render();
        } else {
            console.error("ApexCharts não está carregado. Verifique o enfileiramento do script.");
        }
    });
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <?php
}
