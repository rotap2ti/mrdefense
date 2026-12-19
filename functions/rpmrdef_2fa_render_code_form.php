<?php
// rpmrdef_2fa_render_code_form.php
if (!defined('ABSPATH')) { exit; }

/**
 * Renderiza a tela "digite o código" SEM os campos de usuário/senha.
 * Usada tanto na 1ª exibição quanto num reenvio com código errado.
 * O form volta pro wp-login.php normal (sem action especial na URL) —
 * quem decide o que fazer com ele é rpmrdef_2fa_handle_code_submission(),
 * que roda em login_init antes de qualquer outra coisa.
 */
function rpmrdef_2fa_render_code_form($token, $error = '') {
    login_header('Verificação em duas etapas', '', null);
    ?>
    <form name="mrdef2faform" id="mrdef2faform" action="<?php echo esc_url(wp_login_url()); ?>" method="post">
        <?php if ($error !== ''): ?>
            <div id="login_error"><?php echo esc_html($error); ?></div>
        <?php endif; ?>
        <p>Enviamos um código de verificação para o Telegram. Digite abaixo para concluir o login:</p>
        <p>
            <label for="rpmrdef_2fa_code">Código</label>
            <input type="text" name="rpmrdef_2fa_code" id="rpmrdef_2fa_code" class="input" inputmode="numeric" pattern="[0-9]*" maxlength="6" autocomplete="one-time-code" autofocus>
        </p>
        <input type="hidden" name="rpmrdef_2fa_token" value="<?php echo esc_attr($token); ?>">
        <?php wp_nonce_field('rpmrdef_2fa_verify'); ?>
        <p class="submit">
            <input type="submit" class="button button-primary button-large" value="Confirmar">
        </p>
    </form>
    <p id="backtoblog"><a href="<?php echo esc_url(wp_login_url()); ?>">← Voltar ao login</a></p>
    <?php
    login_footer();
    exit;
}