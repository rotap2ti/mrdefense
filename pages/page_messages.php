<?php
if (!defined('ABSPATH')) { exit; }

function rpmrdef_render_messages(): void {
    if (!current_user_can('manage_options')) return;
    if (isset($_POST['rpmrdef_save_messages'])) {
        check_admin_referer('rpmrdef_save_messages');
        update_option('rpmrdef_block_message', sanitize_textarea_field(wp_unslash($_POST['rpmrdef_block_message'] ?? '')));
        update_option('rpmrdef_telegram_message_template', sanitize_textarea_field(wp_unslash($_POST['rpmrdef_telegram_message_template'] ?? '')));
        foreach (rpmrdef_message_types() as $type => $label) {
            update_option('rpmrdef_message_' . $type . '_telegram', sanitize_textarea_field(wp_unslash($_POST['rpmrdef_message_' . $type . '_telegram'] ?? '')));
            update_option('rpmrdef_message_' . $type . '_web', sanitize_textarea_field(wp_unslash($_POST['rpmrdef_message_' . $type . '_web'] ?? '')));
        }
        echo '<div class="notice notice-success"><p>Mensagens salvas.</p></div>';
    }
    $telegram_template = (string) get_option('rpmrdef_telegram_message_template', "❌ {type}\n{message}\nIP: {ip}\nMotivo: {reason}\nURL: {url}\nData: {date}");
    if (strpos($telegram_template, '{message}') === false) $telegram_template .= "\n{message}";
    ?>
    <div class="wrap mrdef-messages">
      <header class="mrdef-page-hero">
        <span class="mrdef-page-eyebrow">TEXTOS E ALERTAS</span>
        <h1>Mensagens</h1>
        <p>Personalize os avisos enviados ao Telegram e exibidos nas páginas web.</p>
      </header>
      <form method="post">
        <?php wp_nonce_field('rpmrdef_save_messages'); ?>
        <h2>Mensagens por tipo de evento</h2>
        <table class="widefat striped"><thead><tr><th>Tipo de evento</th><th>Mensagem enviada ao Telegram</th><th>Mensagem exibida na página web</th></tr></thead><tbody>
        <?php foreach (rpmrdef_message_types() as $type => $label): ?>
          <tr>
            <th scope="row"><?php echo esc_html($label); ?></th>
            <?php
            $telegram_message = (string) get_option('rpmrdef_message_' . $type . '_telegram', '');
            if ($type === 'abuseip' && trim($telegram_message) === '') {
                $telegram_message = 'Pontuação AbuseIPDB: {abuseConfidenceScore}';
            }
            ?>
            <td><textarea class="large-text" rows="3" name="<?php echo esc_attr('rpmrdef_message_' . $type . '_telegram'); ?>" placeholder="Usar template geral do Telegram"><?php echo esc_textarea($telegram_message); ?></textarea></td>
            <td><textarea class="large-text" rows="3" name="<?php echo esc_attr('rpmrdef_message_' . $type . '_web'); ?>" placeholder="Usar mensagem web geral"><?php echo esc_textarea((string) get_option('rpmrdef_message_' . $type . '_web', '')); ?></textarea></td>
          </tr>
        <?php endforeach; ?>
        </tbody></table>
        <p class="description">Na mensagem do evento AbuseIP, use <code>{abuseConfidenceScore}</code> para incluir a pontuação retornada pela API.</p>
        <h2>Mensagens gerais</h2>
        <table class="form-table"><tbody>
          <tr><th><label for="rpmrdef_telegram_message_template">Mensagem de alerta do Telegram</label></th><td><textarea class="large-text" rows="7" id="rpmrdef_telegram_message_template" name="rpmrdef_telegram_message_template"><?php echo esc_textarea($telegram_template); ?></textarea><p class="description">Template usado para compor os alertas do Telegram. Placeholders: <code>{message}</code>, <code>{ip}</code>, <code>{reason}</code>, <code>{url}</code>, <code>{date}</code>, <code>{type}</code>, <code>{abuseConfidenceScore}</code>.</p></td></tr>
          <tr><th><label for="rpmrdef_block_message">Mensagem web geral</label></th><td><textarea class="large-text" rows="4" id="rpmrdef_block_message" name="rpmrdef_block_message"><?php echo esc_textarea((string) get_option('rpmrdef_block_message', 'Acesso negado. Este endereço IP não está autorizado.')); ?></textarea><p class="description">Fallback exibido quando o tipo de evento não tem uma mensagem web específica. Aceita <code>{ip}</code>, <code>{reason}</code>, <code>{url}</code>, <code>{date}</code> e <code>{type}</code>.</p></td></tr>
        </tbody></table>
        <p><button class="button button-primary" type="submit" name="rpmrdef_save_messages" value="1">Salvar mensagens</button></p>
      </form>
    </div>
    <?php
}
