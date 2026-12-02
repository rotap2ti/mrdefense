<?php 
// includes/admin/dashboard.php
if (!defined('ABSPATH')) { exit; }

function mrdef_render_dashboard() {
        
    if (!current_user_can('manage_options')) { return; }
    $days = (int)get_option('mrdef_dashboard_chart_days', 30);
    $num_dashb = (int)get_option('mrdef_limit_log_dashboard', 10);

    $data = mrdef_db_uniq_logs($num_dashb);
    
    $mes = (int) date('m');
    
    $meses = [
        1  => 'Janeiro',
        2  => 'Fevereiro',
        3  => 'Março',
        4  => 'Abril',
        5  => 'Maio',
        6  => 'Junho',
        7  => 'Julho',
        8  => 'Agosto',
        9  => 'Setembro',
        10 => 'Outubro',
        11 => 'Novembro',
        12 => 'Dezembro',
    ];

?>

    <div class="header">
        <div class="header-content text-center">
            <nav class="navbar navbar-expand">
                <div class="collapse navbar-collapse justify-content-between">
                    <h2 class=""> Mr Defense - Registros ao Mês de <?php echo $meses[$mes]; ?></h2>
                </div>
            </nav>
        </div>
    </div>
    <div class="wp-mrdef content-body pe-4">
        <!-- row -->
        <div class="container-fluid">
            <!-- Cabeçalho -->
            <div class="row">
                <div class="col-lg-3 col-sm-6">
                    <div class="card">
                        <div class="stat-widget-two card-body">
                            <div class="stat-content">
                                <div class="stat-text">Acessos principal </div>
                                <div class="stat-digit"> <i class="fa fa-bar-chart" aria-hidden="true"></i> <?php echo $data['reglog']; ?></div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-sm-6">
                    <div class="card">
                        <div class="stat-widget-two card-body">
                            <div class="stat-content">
                                <div class="stat-text">Ip distintos </div>
                                <div class="stat-digit"> <i class="fa fa-info"></i><?php echo $data['ipslog']; ?></div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-sm-6">
                    <div class="card">
                        <div class="stat-widget-two card-body">
                            <div class="stat-content">
                                <div class="stat-text">Brute Force</div>
                                <div class="stat-digit"> <i class="fa fa-hand-rock-o"></i> <?php echo $data['bforce']; ?></div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-sm-6">
                    <div class="card">
                        <div class="stat-widget-two card-body">
                            <div class="stat-content">
                                <div class="stat-text">Navegadores</div>
                                <div class="stat-digit"> <i class="fa fa-globe"></i><?php echo $data['navlog']; ?></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Cabeçalho -->
            <!-- Line Logs -->
            <div class="row">
                <div class="col-lg-6 col-sm-12">
                    <div class="card">
                        <div class="card-body table-responsive">
                            <div class="stat-widget-two">
                                <div class="stat-content">
                                    <div class="profile-blog pt-3 border-bottom-1 pb-1">
                                        <h3 class="text-primary d-inline">Páginas de maior acesso</h3>
                                        <a href="<?php echo admin_url('admin.php?page=mrdef-logs&log=url'); ?>" class="pull-right f-s-16">Continue...</a> 
                                        <h5>Total de acesso das <br><?php echo $num_dashb; ?> página mais acessadas: <?php echo $data['reglog_dash']; ?></h5>
                                    </div>
                                </div>
                                <table class="table table-striped">
                                    <thead><tr><th>Qtde</th><th>URL</th></tr></thead>
                                    <tbody><?php
                                    $logs_url = mrdef_db_get_logs_url($num_dashb);
                                    foreach ($logs_url as $log): ?> 
                                        <tr>
                                            <td><?php echo esc_html($log['total']); ?></td>
                                            <td class="text-nowrap text-left"><?php echo esc_html($log['r_uri']); ?></td>
                                        </tr> <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6 col-sm-12">
                    <div class="card">
                        <div class="card-body table-responsive" > <!-- /* style="overflow-x: hidden; overflow-y: hidden;" */  -->
                            <div class="stat-widget-two">
                                <div class="stat-content">
                                    <div class="profile-blog pt-3 border-bottom-1 pb-1">
                                        <h3 class="text-primary d-inline">Navegadores de maior acesso</h3>
                                            <a href="<?php echo admin_url('admin.php?page=mrdef-logs&log=navigator'); ?>" class="pull-right f-s-16">Continue...</a>
                                        <h5> Total de acesso dos <br><?php echo $num_dashb; ?> navegadores mais utilizados:<?php echo $data['navlog_dash']; ?></h5>
                                    </div>
                                </div>
                            </div>
                            <table class="table table-striped">
                                <thead><tr><th>Qtde</th><th>URL</th></tr></thead>
                                <tbody><?php
                                $logs_brw = mrdef_db_get_logs_brw($num_dashb);
                                foreach ($logs_brw as $log): ?> 
                                    <tr>
                                        <td><?php echo esc_html($log['total']); ?></td>
                                        <td class="text-nowrap"><?php echo esc_html($log['browser']); ?></td>
                                    </tr> <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Line Logs -->
            <div class="row">
                <div class="col-lg-12 col-sm-12">
                    <div class="card">
                        <div class="card-body table-responsive">
                            <div class="stat-widget-two">
                                <div class="stat-content">
                                    <div class="profile-blog pt-3 border-bottom-1 pb-1">
                                        <h3 class="text-primary d-inline">Lista das <?php echo $num_dashb + 5; ?> ultimas página acessadas</h3>
                                        <a href="<?php echo admin_url('admin.php?page=mrdef-logs'); ?>" class="pull-right f-s-16">Continue...</a>
                                        <h5>Total <?php echo $data['reglog_geral']; ?></h5>
                                    </div>
                                </div>
                                <table class="table table-striped text-left">
                                    <thead>
                                        <tr>
                                            <th>IP</th>
                                            <th>Horário</th>
                                            <th>URL</th>
                                            <th>Navegador</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                    <?php
                                    $i = 0;
                                    $logs_grl = mrdef_db_get_logs_url();
                                    foreach ($logs_grl as $logs): 
                                    if($i > $num_dashb + 5) continue; ?>
                                        <tr>
                                            <td><?php echo $logs['ipv4']; ?></td>
                                            <td class="text-nowrap"><?php echo esc_html($logs['data']); ?></td>
                                            <td class="text-wrap"><?php echo esc_html($logs['r_uri']); ?></td>
                                            <td class="text-wrap"><?php echo esc_html($logs['browser']); ?></td>
                                        </tr>
                                    <?php $i++; endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="row">&nbsp;</div>
        </div>
    </div>
    <?php
}  