<?php

namespace MrDefense\Telegram\Commands;

use Longman\TelegramBot\Commands\UserCommand;
use Longman\TelegramBot\Entities\ServerResponse;
use Longman\TelegramBot\Request;

/**
 * Inicia a inclusão de IP por conversa; mantém compatibilidade com argumentos inline.
 */
class AddIpCommand extends UserCommand
{
    protected $name        = 'add_ip';
    protected $description = 'Adiciona um IP à whitelist ou blacklist';
    protected $usage       = '/add_ip';
    protected $version     = '1.0.0';

    public function execute(): ServerResponse
    {
        $message = $this->getMessage();
        $text = trim((string) $message->getText());
        if (preg_match('/^\/add_ip(?:@\w+)?\s+\S/i', $text)) {
            \rpmrdef_telegram_handle_add_command((int) $message->getChat()->getId(), '/add_ip', $text);
        } else {
            \rpmrdef_telegram_start_add_conversation($message, 'ip');
        }

        return Request::emptyResponse();
    }
}
