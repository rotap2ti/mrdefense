<?php
// pages/page_rxml.php
if (!defined('ABSPATH')) { exit; }

function rpmrdef_render_lxml() {

    if (!current_user_can('manage_options')) {
        return;
    }

    global $wpdb;

    $table = $wpdb->prefix . RPMRDEF_CAP_XMLRPC;

    /*
     * ---------------------------------------------------------
     * FILTRO
     * ---------------------------------------------------------
     */

    $get_log = isset($_GET['log'])
        ? sanitize_text_field(wp_unslash($_GET['log']))
        : null;


    /*
     * ---------------------------------------------------------
     * BUSCA OS LOGS
     * ---------------------------------------------------------
     */

    $where = '1=1';
    $args  = [];


    /*
     * Filtro opcional por IP
     */
    if ($get_log !== null && $get_log !== '') {

        $where .= ' AND ip = %s';
        $args[] = $get_log;
    }


    /*
     * ---------------------------------------------------------
     * CONSULTA PRINCIPAL
     * ---------------------------------------------------------
     */

    $sql = "
        SELECT
            id,
            ip,
            method,
            uri,
            user_agent,
            referer,
            content_type,
            content_length,
            request_headers,
            post_data,
            created_at
        FROM {$table}
        WHERE {$where}
        ORDER BY id DESC
    ";

    if (!empty($args)) {
        $sql = $wpdb->prepare($sql, $args);
    }

    $logs = $wpdb->get_results($sql, ARRAY_A);


    /*
     * ---------------------------------------------------------
     * DADOS DO GRÁFICO
     * ---------------------------------------------------------
     */

    $monthly_sql = "
        SELECT
            DATE_FORMAT(created_at, '%%Y-%%m') AS month,
            COUNT(*) AS count
        FROM {$table}
        WHERE {$where}
        GROUP BY DATE_FORMAT(created_at, '%%Y-%%m')
        ORDER BY month ASC
    ";

    if (!empty($args)) {
        $monthly_sql = $wpdb->prepare($monthly_sql, $args);
    }

    $monthly_data = $wpdb->get_results(
        $monthly_sql,
        ARRAY_A
    );


    /*
     * Processa os dados para ApexCharts
     */

    $categories = [];
    $series_data = [];

    foreach ($monthly_data as $item) {

        $categories[] = $item['month'];
        $series_data[] = (int) $item['count'];
    }


    /*
     * ---------------------------------------------------------
     * MÉTODOS XML-RPC
     * ---------------------------------------------------------
     *
     * Tenta identificar o <methodName> dentro do XML recebido.
     */

    foreach ($logs as &$log) {

        $log['xmlrpc_method'] = '';

        if (!empty($log['post_data'])) {

            $post_data = json_decode(
                $log['post_data'],
                true
            );

            if (
                is_array($post_data) &&
                isset($post_data['raw'])
            ) {

                $xml = $post_data['raw'];

                if (
                    preg_match(
                        '/<methodName>\s*(.*?)\s*<\/methodName>/is',
                        $xml,
                        $match
                    )
                ) {
                    $log['xmlrpc_method'] = trim(
                        wp_strip_all_tags($match[1])
                    );
                }
            }
        }
    }

    unset($log);


    /*
     * ---------------------------------------------------------
     * CSS
     * ---------------------------------------------------------
     */

    wp_enqueue_style(
        'mrdef-admincss',
        RPMRDEF_PLUGIN_URL . 'assets/css/admin.css',
        [],
        RPMRDEF_VERSION
    );

    wp_enqueue_style(
        'mrdef-card',
        RPMRDEF_PLUGIN_URL . 'assets/css/mrdef-card.css',
        ['mrdef-admincss'],
        RPMRDEF_VERSION
    );

    wp_enqueue_style(
        'mrdef-bootstrap.min',
        RPMRDEF_PLUGIN_URL . 'assets/css/externo_bootstrap.min.css',
        [],
        '5.3.8',
        'all'
    );

    wp_enqueue_style(
        'mrdef-dataTables.bootstrap5.min',
        RPMRDEF_PLUGIN_URL . 'assets/css/externo_dataTables.bootstrap5.min.css',
        [],
        '1.13.6',
        'all'
    );


    /*
     * ---------------------------------------------------------
     * JAVASCRIPT
     * ---------------------------------------------------------
     */

    wp_enqueue_script(
        'datatables-js',
        RPMRDEF_PLUGIN_URL . 'assets/js/externo_jquery.dataTables.min.js',
        ['jquery'],
        null,
        true
    );

    wp_enqueue_script(
        'datatables-bs-js',
        RPMRDEF_PLUGIN_URL . 'assets/js/externo_dataTables.bootstrap5.min.js',
        ['datatables-js'],
        null,
        true
    );

    wp_enqueue_script(
        'apexcharts-js',
        RPMRDEF_PLUGIN_URL . 'assets/js/externo_ApexCharts.js',
        [],
        null,
        true
    );

    ?>

    <div class="wp-mrdef container-fluid mrdef-report-page">

        <header class="mrdef-report-heading"><h1>(XML-RPC) Detalhes e Monitoramento</h1></header>

        <div
            id="mrdefLogRegChart"
            style="height: 300px; width: 100%;">
        </div>


        <div class="row">

            <div class="col-12">

                <div class="card-header">
                    Logs XML-RPC
                </div>

                <div class="card-body table-responsive">

                    <table
                        id="mrdefLogRegTable"
                        class="table table-striped wpipf-log-table">

                        <thead>

                            <tr>

                                <th class="col-id">
                                    ID
                                </th>

                                <th class="col-ip">
                                    IP
                                </th>

                                <th class="col-date">
                                    Data/Hora
                                </th>

                                <th class="col-method">
                                    Método XML-RPC
                                </th>

                                <th class="col-url">
                                    URL
                                </th>

                                <th class="col-content-type">
                                    Content-Type
                                </th>

                                <th class="col-qty">
                                    Tamanho
                                </th>

                                <th class="col-ua">
                                    User-Agent
                                </th>

                                <th class="col-action">
                                    POST
                                </th>

                            </tr>

                        </thead>

                        <tbody>

                        <?php foreach ($logs as $log): ?>

                            <tr>

                                <td>
                                    <?php
                                    echo esc_html(
                                        $log['id']
                                    );
                                    ?>
                                </td>

                                <td>
                                    <?php
                                    echo esc_html(
                                        $log['ip']
                                    );
                                    ?>
                                </td>

                                <td>
                                    <?php
                                    echo esc_html(
                                        $log['created_at']
                                    );
                                    ?>
                                </td>

                                <td>

                                    <?php
                                    if (
                                        $log['xmlrpc_method'] !== ''
                                    ) {
                                        echo '<strong>';
                                        echo esc_html(
                                            $log['xmlrpc_method']
                                        );
                                        echo '</strong>';
                                    } else {
                                        echo '<span class="text-muted">';
                                        echo 'Não identificado';
                                        echo '</span>';
                                    }
                                    ?>

                                </td>

                                <td class="text-break">

                                    <?php
                                    echo esc_html(
                                        $log['uri']
                                    );
                                    ?>

                                </td>

                                <td class="text-break">

                                    <?php
                                    echo esc_html(
                                        $log['content_type']
                                    );
                                    ?>

                                </td>

                                <td class="text-center">

                                    <?php
                                    echo esc_html(
                                        number_format_i18n(
                                            (int) $log['content_length']
                                        )
                                    );
                                    ?>

                                    bytes

                                </td>

                                <td class="text-break">

                                    <?php
                                    echo esc_html(
                                        $log['user_agent']
                                    );
                                    ?>

                                </td>

                                <td class="text-center">

                                    <button
                                        type="button"
                                        class="button button-small mrdef-view-xmlrpc"
                                        data-id="<?php echo esc_attr($log['id']); ?>"
                                        data-post="<?php echo esc_attr($log['post_data']); ?>"
                                    >
                                        Visualizar
                                    </button>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            </div>

        </div>

    </div>


    <!--
    ============================================================
    MODAL PARA VISUALIZAÇÃO DO POST
    ============================================================
    -->

    <div
        class="modal fade"
        id="mrdefXmlrpcModal"
        tabindex="-1"
        aria-hidden="true">

        <div class="modal-dialog modal-xl">

            <div class="modal-content">

                <div class="modal-header">

                    <h5 class="modal-title">
                        Conteúdo POST XML-RPC
                    </h5>

                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="modal">
                    </button>

                </div>

                <div class="modal-body">

                    <pre
                        id="mrdefXmlrpcContent"
                        style="
                            white-space: pre-wrap;
                            word-break: break-word;
                            max-height: 600px;
                            overflow: auto;
                        "></pre>

                </div>

                <div class="modal-footer">

                    <button
                        type="button"
                        class="btn btn-secondary"
                        data-bs-dismiss="modal">

                        Fechar

                    </button>

                </div>

            </div>

        </div>

    </div>


    <script>

    jQuery(document).ready(function($) {

        /*
         * -----------------------------------------------------
         * DATATABLE
         * -----------------------------------------------------
         */

        $('#mrdefLogRegTable').DataTable({

            pageLength: 50,

            order: [
                [0, 'desc']
            ],

            language: {
                url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/pt-BR.json'
            }

        });


        /*
         * -----------------------------------------------------
         * APEXCHARTS
         * -----------------------------------------------------
         */

        var monthlyCategories =
            <?php echo wp_json_encode($categories); ?>;

        var monthlySeriesData =
            <?php echo wp_json_encode($series_data); ?>;


        var options = {

            chart: {

                type: 'line',

                height: 300,

                toolbar: {
                    show: true
                }

            },

            series: [{

                name: 'Requisições XML-RPC',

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
                    text: 'Quantidade de Requisições'
                }

            },

            title: {

                text: 'Requisições XML-RPC por Mês',

                align: 'center'

            },

            tooltip: {

                y: {

                    formatter: function(val) {

                        return val +
                            " requisições";

                    }

                }

            }

        };


        if (
            typeof ApexCharts !== 'undefined'
        ) {

            var chart = new ApexCharts(
                document.querySelector(
                    "#mrdefLogRegChart"
                ),
                options
            );

            chart.render();

        } else {

            console.error(
                "ApexCharts não está carregado."
            );

        }


        /*
         * -----------------------------------------------------
         * VISUALIZAÇÃO DO POST
         * -----------------------------------------------------
         */

        $('.mrdef-view-xmlrpc').on(
            'click',
            function() {

                var postData =
                    $(this).attr('data-post');

                try {

                    var decoded =
                        JSON.parse(postData);

                    if (
                        decoded &&
                        decoded.raw !== undefined
                    ) {

                        postData =
                            decoded.raw;
                    }

                } catch (e) {

                    /*
                     * Caso o JSON não possa ser interpretado,
                     * mantém o conteúdo original.
                     */

                }


                $('#mrdefXmlrpcContent')
                    .text(postData);


                /*
                 * Bootstrap 5
                 */

                var modalElement =
                    document.getElementById(
                        'mrdefXmlrpcModal'
                    );

                if (
                    typeof bootstrap !== 'undefined'
                ) {

                    var modal =
                        bootstrap.Modal.getOrCreateInstance(
                            modalElement
                        );

                    modal.show();
                }

            }
        );

    });

    </script>

    <?php
}
