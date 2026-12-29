<?php
// functions/rpmrdef_telegram_get_instance.php
if (!defined('ABSPATH')) { exit; }

function rpmrdef_telegram_get_instance(): ?\Longman\TelegramBot\Telegram {
    static $telegram           = null;
    static $handler_registered = false;

    if ($telegram !== null) {
        // error_log('[Mr Defense] static telegram: Not Null');
        return $telegram;
    } else
        error_log('[Mr Defense] static telegram: Is Null');

    try {
        $autoload = trailingslashit(WP_PLUGIN_DIR) . 'vendor/autoload.php';
        if (!file_exists($autoload)) {
            error_log('[Mr Defense] vendor/autoload.php não encontrado em: ' . $autoload);
            return null;
        } else error_log('[Mr Defense] vendor/autoload.php encontrado em: ' . $autoload);
        require_once $autoload;

        $token = trim((string) get_option('rpmrdef_telegram_token', ''));
        if ($token === '') {
            error_log('[Mr Defense] Token Is Null: ' . $token);
            return null;
        } 

        $telegram = new \Longman\TelegramBot\Telegram($token, '');
        // error_log('[Mr Defense] try new telegram: Set');

        $admin_id = (int) trim((string) get_option('rpmrdef_telegram_chat_id', ''));
        if ($admin_id > 0) {
            // error_log('[Mr Defense] Admin Definido Telegram: ' . $admin_id);
            $telegram->enableAdmin($admin_id);
        } else error_log('[Mr Defense] Admin Definido Telegram: ' . $admin_id);

        $commands_dir = __DIR__ . '/../includes/telegram/commands';
        // error_log('[Mr Defense] commands dir: ' . $commands_dir . ' | existe: ' . var_export(is_dir($commands_dir), true));
        $telegram->addCommandsPaths([$commands_dir]);

        if (!$handler_registered) {
            \Longman\TelegramBot\Commands\SystemCommands\CallbackqueryCommand::addCallbackHandler(
                'rpmrdef_telegram_handle_callback_query'
            );
            // error_log('[Mr Defense] Handle Telegram: Definido');
            $handler_registered = true;
        } // else error_log('[Mr Defense] Handle Telegram: Não foi possível definir o Handle');

        return $telegram;
    } catch (\Throwable $e) {
        error_log(sprintf(
            '[Mr Defense] ERRO FATAL em rpmrdef_telegram_get_instance(): [%s] %s em %s:%d',
            get_class($e),
            $e->getMessage(),
            $e->getFile(),
            $e->getLine()
        ));
        $telegram = null;
        return null;
    }
}

/*
function rpmrdef_telegram_get_instance(): ?\Longman\TelegramBot\Telegram {
    static $telegram           = null;
    static $handler_registered = false;

    if ($telegram !== null) {
        error_log('[Mr Defense] static telegram: Not Null');
        return $telegram;
    } else 
        error_log('[Mr Defense] static telegram: Is Null');

    // Vendor compartilhado em WP_PLUGIN_DIR/vendor/autoload.php (composer telegram-bot/longman).
    // Ajuste este caminho se o vendor estiver em outro lugar no seu ambiente.
    $autoload = trailingslashit(WP_PLUGIN_DIR) . 'vendor/autoload.php';
    if (!file_exists($autoload)) {
        error_log('[Mr Defense] vendor/autoload.php não encontrado em: ' . $autoload);
        return null;
    } else error_log('[Mr Defense] vendor/autoload.php encontrado em: ' . $autoload);
    require_once $autoload;

    $token = trim((string) get_option('rpmrdef_telegram_token', ''));
    if ($token === '') {
        return null;
    } else error_log('[Mr Defense] Token encontrado: ' . $token);

    try {
        // bot_username vazio de propósito: não usamos @menção a bot em grupo,
        // só comandos diretos em chat privado.
        $telegram = new \Longman\TelegramBot\Telegram($token, '');
        if ($telegram !== null) {
            error_log('[Mr Defense] try new telegram: Set');
        } 
    } catch (\Longman\TelegramBot\Exception\TelegramException $e) {
        error_log('[Mr Defense] Falha ao iniciar o bot do Telegram: ' . $e->getMessage());
        return null;
    }

    // Habilita o admin nativo da lib: comandos em commands/ que estendem
    // AdminCommand só resolvem pra quem está nesta lista (silêncio pra
    // qualquer outro remetente, e $private_only=true de brinde).
    $admin_id = (int) trim((string) get_option('rpmrdef_telegram_chat_id', ''));
    if ($admin_id > 0) {
        error_log('[Mr Defense] Admin Definido Telegram: ' . $admin_id);
        $telegram->enableAdmin($admin_id);
    } else error_log('[Mr Defense] Admin Definido Telegram: ' . $admin_id);

    // Comandos de texto (/painel, /start, /add_ip, etc.) como classes reais,
    // uma por arquivo, convenção {Nome}Command.php -> /nome_do_comando.
    $telegram->addCommandsPaths([__DIR__ . '/commands']);

    // Registra (uma única vez por request) o handler de todo clique em botão inline.
    if (!$handler_registered) {
        \Longman\TelegramBot\Commands\SystemCommands\CallbackqueryCommand::addCallbackHandler(
            'rpmrdef_telegram_handle_callback_query'
        );
        error_log('[Mr Defense] Handle Telegram: Definido');
        $handler_registered = true;
    } else error_log('[Mr Defense] Handle Telegram: Não foi possível definir o Handle');

    return $telegram;
}

*/