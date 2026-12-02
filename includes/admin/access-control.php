<?php
// includes/admin/access-control.php
if (!defined('ABSPATH')) { exit; }

function mrdef_render_access_control() {
    if (!current_user_can('manage_options')) { return; }

    wp_enqueue_style('mrdef-admincss',      MRDEF_PLUGIN_URL . 'assets/css/admin.css',              [], MRDEF_VERSION);
    wp_enqueue_style('mrdef-card',          MRDEF_PLUGIN_URL . 'assets/css/mrdef-card.css',         ['mrdef-admincss'], MRDEF_VERSION);
    wp_enqueue_style('mrdef-bootstrap.min', MRDEF_PLUGIN_URL . 'assets/css/externo_bootstrap.min.css', [], '5.3.8', 'all');

    $save = null;
    $white = mrdef_db_get_list('white');
    $black = mrdef_db_get_list('black');

    // --- NOVO: links (Referer) liberados/proibidos ---
    $save_link  = null;
    $link_white = mrdef_db_get_link_list('white');
    $link_black = mrdef_db_get_link_list('black');

    if (isset($_POST['mrdef_add_link_control'])) {
        check_admin_referer('mrdef_linkcontrol_add_nonce');
        $link_raw = isset($_POST['link']) ? trim((string) wp_unslash($_POST['link'])) : '';
        $list_l   = (($_POST['list'] ?? 'black') === 'white') ? 'white' : 'black';
        $clean    = mrdef_is_valid_link($link_raw);
        if ($clean === false) {
            $save_link = '1';
        } else {
            $save_link = mrdef_db_add_link($clean, $list_l) ? '0' : '1';
        }
    }
    // --- fim novo ---

    if (isset($_POST['mrdef_add_ip_control'])) {
        $ip         = isset($_POST['ip']) ? trim(sanitize_text_field(wp_unslash($_POST['ip']))) : '';
        $list       = isset($_POST['list']) ? sanitize_key(wp_unslash($_POST['list'])) : 'black';
        $isblock    =   ($list === 'black' ? 'sim' : 'não');
        $rang = mrdef_is_valid_ips($ip);
        check_admin_referer('mrdef_ipcontrol_add_id_nonce');
        if (!$rang || !in_array($list, ['white', 'black'], true)) $save = '1';
        else $save = mrdef_db_add_ip($ip, $list, $isblock, '0') ? '0' : '1';
    }
    ?>
    <div class="wp-mrdef container-fluid">
        <h1>Controle de Acesso</h1>
        <p>Prioridade: Whitelist (Permitir) -> Blacklist (Bloquear) -> Padrão (Bloquear)</p>

        <?php if($save_link !== null) { ?>
            <div class="row">
                <div class="col-lg-6 offset-lg-3 col-md-6 offset-md-3 col-sm-8 offset-sm-2 text-center">
                    <?php if($save_link === '0') { ?>
                        <div class="alert alert-info shadow-sm">Link salvo com sucesso.</div>
                    <?php } else { ?>
                        <div class="alert alert-warning shadow-sm">Erro ao salvar o link. Verifique o formato (ex: exemplo.com ou https://exemplo.com/pagina).</div>
                    <?php } ?>
                </div>
            </div>
        <?php } ?>

        <?php if($save !== null) {
            echo '<div class="row"> 
            <div class="col-lg-6 offset-lg-3 col-md-6 offset-md-3 col-sm-8 offset-sm-2 text-center">';
                if($save === '0') echo '<div class="alert alert-info shadow-sm">Alterações aplicadas com sucesso. </div>'; else
                if($save === '1') echo '<div class="alert alert-warning shadow-sm">Erro ao aplicar alterações. </div>'; 
                echo '
            </div>
        </div>'; } ?> 

        <!-- NOVO: quadros de inclusão de links liberados/proibidos -->
        <div class="row">
            <div class="col-md-6 col-sm-12 d-flex flex-column">
                <div class="card h-100">
                    <div class="card-header">Adicionar Link Liberado</div>
                    <div class="card-body">
                        <form id="mrdefLinkWhiteForm" method="post">
                            <div class="mb-2">
                                <label class="form-label">URL / Host</label>
                                <input type="text" class="form-control" name="link" maxlength="255" required placeholder="exemplo.com ou https://exemplo.com/pagina">
                            </div>
                            <input type="hidden" name="list" value="white">
                            <?php wp_nonce_field('mrdef_linkcontrol_add_nonce'); ?>
                            <button type="submit" name="mrdef_add_link_control" class="btn btn-primary">Adicionar</button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-sm-12 d-flex flex-column">
                <div class="card h-100">
                    <div class="card-header">Adicionar Link Proibido</div>
                    <div class="card-body">
                        <form id="mrdefLinkBlackForm" method="post">
                            <div class="mb-2">
                                <label class="form-label">URL / Host</label>
                                <input type="text" class="form-control" name="link" maxlength="255" required placeholder="exemplo.com ou https://exemplo.com/pagina">
                            </div>
                            <input type="hidden" name="list" value="black">
                            <?php wp_nonce_field('mrdef_linkcontrol_add_nonce'); ?>
                            <button type="submit" name="mrdef_add_link_control" class="btn btn-primary">Adicionar</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        <!-- fim novo -->

        <div class="row">
            <div class="col-md-4 col-sm-12 d-flex flex-column">
                <div class="card h-100"> 
                    <div class="card-header">Consultar CIDR</div>
                    <div class="card-body">
                        <form id="mrdefCIDRForm">
                            <div class="mb-2">
                                <label class="form-label">CIDR</label>
                                <input type="text" class="form-control" name="ip" id="mrdefCIDRAddId" placeholder="192.168.1.1">
                            </div>
                            <input type="hidden" name="action" value="mrdef_check_cidr_ip">
                            <button type="submit" class="btn btn-primary">Consultar</button>
                        </form>
                        <div  id="mrdefCIDRMsg" class="mt-2"></div>
                    </div>
                </div>
            </div>
            <div class="col-md-4 col-sm-12 d-flex flex-column">
                <div class="card h-100">
                    <div class="card-header">Adicionar IP</div>
                    <div class="card-body">
                        <form id="mrdefIpForm" method="post">
                            <div class="mb-2">
                                <label class="form-label">IP / Range / CIDR</label>
                            <input type="text" class="form-control" name="ip" maxlength="100" required id="mrdefIpAddId" placeholder="(192.168.1.10) (192.168.1.1-192.168.1.255) (10.0.0.0/24)">
                            </div>
                            <div class="mb-2">
                                <label class="form-label">Lista</label>
                                <select class="form-select" name="list" id="mrdefIpSelected">
                                    <option value="white">Whitelist</option>
                                    <option value="black" selected>Blacklist</option>
                                </select>
                            </div>
                            <?php wp_nonce_field('mrdef_ipcontrol_add_id_nonce'); ?>
                            <button type="submit" name="mrdef_add_ip_control" class="btn btn-primary">Adicionar</button>
                        </form>
                        <div  id="mrdefIpMsg" class="mt-2"></div>
                    </div>
                </div>
            </div>
            <div class="col-md-4 col-sm-12 d-flex flex-column">
                <div class="card h-100">
                    <div class="card-header">Consultar Range</div>
                    <div class="card-body">
                        <form id="mrdefRangeForm">
                            <div class="mb-2">
                                <label class="form-label">Range</label>
                                <input type="text" class="form-control" name="ip" id="mrdefRangeId" placeholder="192.168.1.0/24">
                            </div>
                            <input type="hidden" name="action" value="mrdef_check_range_ip">
                            <button type="submit" class="btn btn-primary">Consultar</button>
                        </form>
                        <div  id="mrdefRangeMsg" class="mt-2"></div>
                    </div>
                </div>
            </div>
        </div>

        <form method="post">
            <div class="row">
                <div class="col-lg-6 col-sm-12">
                    <?php wp_nonce_field('mrdef_delete_ip', 'mrdef_delete_ip_nonce'); ?>
                    <div class="card">
                        <div class="card-header">Whitelist</div>
                        <div class="card-body table-responsive">
                            <table class="table table-sm">
                                <thead><tr><th>ID</th><th>IP/Bloco</th><th>Ações</th></tr></thead>
                                <tbody>
                                <?php foreach ($white as $row): ?>
                                    <tr>
                                        <td><?php echo (int)$row->id; ?></td>
                                        <td><?php echo esc_html($row->ip); ?></td>
                                        <td>
                                            <button class="btn btn-danger btn-sm mrdefDeleteIp" data-id="<?php echo (int)$row->id ?>">Remover</button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6 col-sm-12">
                    <div class="card">
                        <div class="card-header">Blacklist</div>
                        <div class="card-body table-responsive">
                            <table class="table table-sm">
                                <thead><tr><th>ID</th><th>IP/Bloco</th><th>Ações</th></tr></thead>
                                <tbody>
                                <?php foreach ($black as $row): ?>
                                    <tr>
                                        <td><?php echo (int)$row->id; ?></td>
                                        <td><?php echo esc_html($row->ip); ?></td>
                                        <td>
                                            <button class="btn btn-danger btn-sm mrdefDeleteIp" data-id="<?php echo (int)$row->id ?>">Remover</button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </form>
        <form method="post">
            <!-- NOVO: tabelas de links liberados/proibidos -->
            <div class="row">
                <div class="col-lg-6 col-sm-12">
                    <?php wp_nonce_field('mrdef_db_delete_link', 'mrdef_db_delete_link_nonce', false); ?>
                    <div class="card">
                        <div class="card-header">Links Liberados</div>
                        <div class="card-body table-responsive">
                            <table class="table table-sm">
                                <thead><tr><th>ID</th><th>Link</th><th>Ações</th></tr></thead>
                                <tbody>
                                <?php foreach ($link_white as $row): ?>
                                    <tr>
                                        <td><?php echo (int)$row->id; ?></td>
                                        <td><?php echo esc_html($row->link); ?></td>
                                        <td>
                                            <button class="btn btn-danger btn-sm mrdefDeleteLink" data-id="<?php echo (int)$row->id ?>">Remover</button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6 col-sm-12">
                    <div class="card">
                        <div class="card-header">Links Proibidos</div>
                        <div class="card-body table-responsive">
                            <table class="table table-sm">
                                <thead><tr><th>ID</th><th>Link</th><th>Ações</th></tr></thead>
                                <tbody>
                                <?php foreach ($link_black as $row): ?>
                                    <tr>
                                        <td><?php echo (int)$row->id; ?></td>
                                        <td><?php echo esc_html($row->link); ?></td>
                                        <td>
                                            <button class="btn btn-danger btn-sm mrdefDeleteLink" data-id="<?php echo (int)$row->id ?>">Remover</button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <!-- fim novo -->
        </form>

    </div>
    <script type="text/javascript">
    jQuery(document).ready(function ($) {
        const ipRegex = /^[0-9a-fA-F:.\-\/ ]*$/;
        $('#mrdefIpAddId').on('keyup', function () {
            const value = $(this).val();
            if (!ipRegex.test(value)) {
                $(this).val(
                    value.replace(/[^0-9a-fA-F:.\-\/ ]/g, '')
                );
            }
        });
        $('#mrdefCIDRForm').on('submit', function (e) {
            e.preventDefault();
    
            const form = $(this);
            const btn  = form.find('button[type="submit"]');
            const msg  = $('#mrdefCIDRMsg');
            const ip   = $.trim($('#mrdefCIDRAddId').val());
    
            msg.empty();
    
            if (!ip) {
                msg.html('<div class="alert alert-warning">Informe um IP ou range válido.</div>');
                return;
            }
    
            btn.prop('disabled', true).text('Consultando...');
    
            const apiUrl = 'https://api.hackertarget.com/aslookup/?output=json&q=' + encodeURIComponent(ip);

            $.ajax({
                url: apiUrl,
                method: 'GET',
                dataType: 'json',
                timeout: 8000
            })
            .done(function (response) {
                if (response && response.asn_range) {
                    msg.html(
                        '<div class="alert alert-success">' +
                            '<strong>Host Range:</strong><br>' +
                            '<code>' + response.asn_range + '</code>' +
                        '</div>'
                    );
                    $('#mrdefRangeId').val(response.asn_range);
                    $('#mrdefIpAddId').val(response.asn_range.replace(/[^0-9a-fA-F:.\-\/ ]/g, ''));
                } else {
                    msg.html(
                        '<div class="alert alert-danger">' +
                            'Resposta inválida da API.' +
                        '</div>'
                    );
                }
            })
            .fail(function (xhr, status) {
                let errorMsg = 'Falha ao consultar a API.';
                if (status === 'timeout') {
                    errorMsg = 'Tempo de resposta excedido.';
                }
                msg.html(
                    '<div class="alert alert-danger">' + errorMsg + '</div>'
                );
            })
            .always(function () {
                btn.prop('disabled', false).text('Consultar');
            });
        });
        $('#mrdefRangeForm').on('submit', function (e) {
            e.preventDefault();
    
            const form = $(this);
            const btn  = form.find('button[type="submit"]');
            const msg  = $('#mrdefRangeMsg');
            const ip   = $.trim(form.find('input[name="ip"]').val());
    
            msg.empty();
    
            if (!ip) {
                msg.html('<div class="alert alert-warning">Informe um IP ou range válido.</div>');
                return;
            }
    
            btn.prop('disabled', true).text('Consultando...');
            const apiUrl = 'https://api.hackertarget.com/subnetcalc/?output=json&q=' + encodeURIComponent(ip);
    
            $.ajax({
                url: apiUrl,
                method: 'GET',
                dataType: 'json',
                timeout: 8000
            })
            .done(function (response) {
                if (response && response.host_range) {
                    msg.html(
                        '<div class="alert alert-success">' +
                            '<strong>Host Range:</strong><br>' +
                            '<code>' + response.host_range + '</code>' +
                        '</div>'
                    );
                    $('#mrdefIpAddId').val(response.host_range.replace(/[^0-9a-fA-F:.\-\/ ]/g, ''));
                } else {
                    msg.html(
                        '<div class="alert alert-danger">' +
                            'Resposta inválida da API.' +
                        '</div>'
                    );
                }
    
            })
            .fail(function (xhr, status) {
    
                let errorMsg = 'Falha ao consultar a API.';
    
                if (status === 'timeout') {
                    errorMsg = 'Tempo de resposta excedido.';
                }
    
                msg.html(
                    '<div class="alert alert-danger">' + errorMsg + '</div>'
                );
    
            })
            .always(function () {
                btn.prop('disabled', false).text('Consultar');
            });
        });
    });
    </script>
    <script type="text/javascript">
    jQuery(function ($) {
        $('.table').on('click', '.mrdefDeleteIp', function (e) {
            e.preventDefault();
            const btn   = $(this);
            const row   = btn.closest('tr');
            const id    = btn.data('id');
            const nonce = $('#mrdef_delete_ip_nonce').val();
            if (!id) return;
            btn.prop('disabled', true).text('Removendo...');
            $.post(ajaxurl, {
                action: 'mrdef_delete_ip_ajax',
                id: id,
                nonce: nonce
            })
            .done(function (response) {
        
                if (response.success) {
        
                    row.fadeOut(300, function () {
                        $(this).remove();
                    });
        
                } else {
        
                    alert('Erro ao remover IP: ' + response.data);
                    btn.prop('disabled', false).text('Remover');
                }
        
            })
            .fail(function (jqXHR, textStatus, errorThrown) {
                try {
                    const parsed = JSON.parse(jqXHR.responseText);
                    console.error('Parsed response:', parsed);
                } catch (e) {
                    console.error('Raw response:', jqXHR.responseText);
                }
                console.group('AJAX ERROR');
                console.log('Status HTTP:', jqXHR.status);
                console.log('Status Text:', jqXHR.statusText);
                console.log('textStatus:', textStatus);
                console.log('errorThrown:', errorThrown);
                console.log('Response Text:', jqXHR.responseText);
                console.log('Response Headers:', jqXHR.getAllResponseHeaders());
                console.groupEnd();
            });
        });

        // NOVO: remoção de link (liberado ou proibido)
        $('.table').on('click', '.mrdefDeleteLink', function (e) {
            e.preventDefault();
            const btn   = $(this);
            const row   = btn.closest('tr');
            const id    = btn.data('id');
            const nonce = $('#mrdef_db_delete_link_nonce').val();
            if (!id) return;
            btn.prop('disabled', true).text('Removendo...');
            $.post(ajaxurl, {
                action: 'mrdef_delete_link_ajax',
                id: id,
                nonce: nonce
            })
            .done(function (response) {
                if (response.success) {
                    row.fadeOut(300, function () {
                        $(this).remove();
                    });
                } else {
                    alert('Erro ao remover link: ' + response.data);
                    btn.prop('disabled', false).text('Remover');
                }
            })
            .fail(function (jqXHR, textStatus, errorThrown) {
                console.group('AJAX ERROR (link)');
                console.log('Status HTTP:', jqXHR.status);
                console.log('textStatus:', textStatus);
                console.log('errorThrown:', errorThrown);
                console.log('Response Text:', jqXHR.responseText);
                console.groupEnd();
                btn.prop('disabled', false).text('Remover');
            });
        });
    });    
    </script>
    <?php
}
