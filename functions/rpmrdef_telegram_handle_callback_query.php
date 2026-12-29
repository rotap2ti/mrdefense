<?php
// functions/rpmrdef_telegram_handle_callback_query.php
if (!defined('ABSPATH')) { exit; }

function rpmrdef_telegram_handle_callback_query(\Longman\TelegramBot\Entities\CallbackQuery $callback_query) {
    $from = $callback_query->getFrom();

    if (!$from || !rpmrdef_telegram_is_authorized($from->getId())) {
        return $callback_query->answer([
            'text'       => '🚫 Não autorizado.',
            'show_alert' => true,
        ]);
    }

    $data = (string) $callback_query->getData();

    if (strpos($data, 'rpmrdef_list:') === 0 || strpos($data, 'rpmrdef_del:') === 0) {
        return rpmrdef_telegram_handle_list_callback($callback_query, $data) ?? $callback_query->answer();
    }

    if (strpos($data, 'rpmrdef_toggle:') !== 0) {
        return $callback_query->answer(); // não é um callback nosso; apenas confirma pro Telegram
    }

    $key    = substr($data, strlen('rpmrdef_toggle:'));
    $labels = rpmrdef_get_toggle_labels();

    if (!isset($labels[$key])) {
        return $callback_query->answer(['text' => 'Opção desconhecida.', 'show_alert' => true]);
    }

    $turning_on = ((int) get_option($key, 1)) !== 1;

    if ($turning_on && $key === 'rpmrdef_2fa_enabled' && !rpmrdef_telegram_authentication_is_available()) {
        return $callback_query->answer([
            'text'       => '⚠️ Valide o bot na página Configurações e preencha o ID e o Token da aba 2FA antes de ativar a autenticação.',
            'show_alert' => true,
        ]);
    }

    if ($turning_on && rpmrdef_toggle_needs_whitelist_guard($key) && !rpmrdef_whitelist_has_entries()) {
        return $callback_query->answer([
            'text'       => "⚠️ Não dá pra ativar \"{$labels[$key]}\" com a Whitelist vazia — isso bloquearia o acesso ao wp-admin. Adicione um IP primeiro.",
            'show_alert' => true,
        ]);
    }

    update_option($key, $turning_on ? 1 : 0, false);

    $message = $callback_query->getMessage();
    if ($message && method_exists($message, 'getChat') && method_exists($message, 'getMessageId')) {
        rpmrdef_telegram_send_panel(
            (int) $message->getChat()->getId(),
            (int) $message->getMessageId()
        );
    }

    return $callback_query->answer([
        'text' => $turning_on ? "✅ {$labels[$key]} ativado." : "⛔ {$labels[$key]} desativado.",
    ]);
}
