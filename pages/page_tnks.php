<?php
// includes/admin/admin-thankyou.php

if (!defined('ABSPATH')) {
    exit;
}
 
function mrdef_render_thakyou(){

// CONFIGURAÇÃO PIX
$pix_key   = '';
$pix_name  = 'Mr Defense';
$pix_city  = 'SAO PAULO';
$pix_desc  = 'Apoio ao desenvolvimento do Mr Defense | By Rota Paralela';

// Payload simples (pode ser substituído por EMV completo)
$pix_payload = "PIX|$pix_key|$pix_name|$pix_city|$pix_desc";

// https://quickchart.io/qr?chs=256x256&text=
$qr_code_url = 'https://quickchart.io/qr?chs=250x250&text=' . urlencode($pix_key) . '&caption=' . urlencode($pix_desc);

?>
<div class="row">
<div class="container wrap mb-4">
    <div class="card mb-4" style="max-width:900px;padding:30px;margin-top:20px;">
        <h1 style="margin-top:0;">Obrigado por utilizar o Mr Defense</h1>
        <p style="font-size:16px;line-height:1.6;">
            Este plugin foi desenvolvido com foco em <strong>segurança, performance e boas práticas</strong>,
            ajudando a proteger instalações WordPress contra acessos indevidos, scanners automatizados
            e ataques de camada 7.
        </p>
        <p style="font-size:16px;line-height:1.6;">
            Caso este projeto esteja dentro de um bom agrado ao seu ambiente, sua contribuição espontânea
            auxilia diretamente na continuidade, manutenção e evolução das funcionalidades de segurança.
        </p>
        <hr style="margin:30px 0;">
        <h2>Contribuição via PIX</h2>
        <p>
            Utilize o QR Code abaixo para realizar uma contribuição de forma rápida e segura.
        </p>
        <div style="text-align:center;margin-top:20px;">
            <img src="<?php echo esc_url($qr_code_url); ?>" alt="QR Code PIX" style="max-width:256px;">
        </div>
        <p style="text-align:center;margin-top:15px;">
            <strong>Chave PIX:</strong><br>
            <code><?php echo esc_html($pix_key); ?></code>
        </p>
        <hr style="margin:30px 0;">
        <p style="font-size:13px;color:#666;text-align:center;">
            Mr Defense <?php echo date('Y'); ?> · Segurança aplicada ao WordPress
        </p>
    </div>
</div>
</div>
<?php }