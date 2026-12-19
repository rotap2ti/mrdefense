<?php

namespace MrDefense\Telegram\Commands;

use Longman\TelegramBot\Commands\UserCommand;
use Longman\TelegramBot\Entities\ServerResponse;
use Longman\TelegramBot\Request;

/**
 * Inicia a inclusão de link por conversa; mantém compatibilidade com argumentos inline.
 */
class AddLinkCommand extends UserCommand
{
    protected $name        = 'add_link';
    protected $description = 'Adiciona um link à whitelist ou blacklist';
    protected $usage       = '/add_link';
    protected $version     = '1.0.0';

    public function execute(): ServerResponse
    {
        $message = $this->getMessage();
        $text = trim((string) $message->getText());
        if (preg_match('/^\/add_link(?:@\w+)?\s+\S/i', $text)) {
            \rpmrdef_telegram_handle_add_command((int) $message->getChat()->getId(), '/add_link', $text);
        } else {
            \rpmrdef_telegram_start_add_conversation($message, 'link');
        }

        return Request::emptyResponse();
    }
}
