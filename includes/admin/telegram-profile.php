<?php
// Per-user Telegram destination, configured from the WordPress profile screen.
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Render the Telegram chat ID field on the user's own profile and user edit screens.
 *
 * @param WP_User $user User whose profile is being edited.
 */
function rpmrdef_render_telegram_chat_id_profile_field($user): void
{
    if (!($user instanceof WP_User) || !current_user_can('edit_user', $user->ID)) {
        return;
    }

    $chat_id = (string) get_user_meta($user->ID, 'rpmrdef_telegram_chat_id', true);
    $error   = get_user_meta($user->ID, '_rpmrdef_telegram_chat_id_error', true);
    if ($error) {
        delete_user_meta($user->ID, '_rpmrdef_telegram_chat_id_error');
    }
    ?>
    <h2><?php echo esc_html__('Mr Defense — Telegram', 'mr-defense'); ?></h2>
    <table class="form-table" role="presentation">
        <tr>
            <th>
                <label for="rpmrdef_telegram_chat_id"><?php echo esc_html__('Seu Chat ID do Telegram', 'mr-defense'); ?></label>
            </th>
            <td>
                <?php if ($error) : ?>
                    <p class="notice notice-error inline"><strong><?php echo esc_html($error); ?></strong></p>
                <?php endif; ?>
                <input
                    type="text"
                    name="rpmrdef_telegram_chat_id"
                    id="rpmrdef_telegram_chat_id"
                    value="<?php echo esc_attr($chat_id); ?>"
                    class="regular-text"
                    inputmode="numeric"
                    autocomplete="off"
                    aria-describedby="mrdef-telegram-chat-id-description"
                />
                <p class="description" id="mrdef-telegram-chat-id-description">
                    <?php echo esc_html__('Informe o ID numérico da sua conversa com o bot. Abra o bot e envie /start antes de cadastrar o ID. Deixe em branco para removê-lo.', 'mr-defense'); ?>
                </p>
            </td>
        </tr>
    </table>
    <?php
}
add_action('show_user_profile', 'rpmrdef_render_telegram_chat_id_profile_field');
add_action('edit_user_profile', 'rpmrdef_render_telegram_chat_id_profile_field');

/** Save only the profile owner's chat ID (or a target profile the editor may edit). */
function rpmrdef_save_telegram_chat_id_profile_field($user_id): void
{
    $user_id = absint($user_id);
    if (!$user_id || !current_user_can('edit_user', $user_id) || !isset($_POST['rpmrdef_telegram_chat_id'])) {
        return;
    }

    $raw = trim((string) wp_unslash($_POST['rpmrdef_telegram_chat_id']));
    if ($raw === '') {
        delete_user_meta($user_id, 'rpmrdef_telegram_chat_id');
        delete_user_meta($user_id, '_rpmrdef_telegram_chat_id_error');
        return;
    }

    // Telegram private and group chat IDs are integers; group IDs may be negative.
    if (strlen($raw) > 32 || !preg_match('/^-?[0-9]+$/', $raw)) {
        update_user_meta($user_id, '_rpmrdef_telegram_chat_id_error', __('Chat ID inválido. Informe somente números (o sinal de menos é permitido).', 'mr-defense'));
        return;
    }

    update_user_meta($user_id, 'rpmrdef_telegram_chat_id', $raw);
    delete_user_meta($user_id, '_rpmrdef_telegram_chat_id_error');
}
add_action('personal_options_update', 'rpmrdef_save_telegram_chat_id_profile_field');
add_action('edit_user_profile_update', 'rpmrdef_save_telegram_chat_id_profile_field');
