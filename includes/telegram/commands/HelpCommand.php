<?php

namespace MrDefense\Telegram\Commands;

use Longman\TelegramBot\Commands\UserCommand;
use Longman\TelegramBot\Entities\ServerResponse;
use Longman\TelegramBot\Request;

/**
 * /help — lista de comandos. Funciona em chat privado e postado direto
 * num canal gerenciado (nesse caso a lista vai pro privado do admin, e o
 * "/help" cru é apagado do canal).
 */
class HelpCommand extends UserCommand
{
    protected $name        = 'help';
    protected $description = 'Mostra a lista de comandos disponíveis';
    protected $usage       = '/help';
    protected $version     = '1.0.0';

    public function execute(): ServerResponse
    {
        $message    = $this->getMessage();
        $in_channel = $message->getChat()->getType() === 'channel';

        if ($in_channel) {
            Request::deleteMessage([
                'chat_id'    => $message->getChat()->getId(),
                'message_id' => $message->getMessageId(),
            ]);
        }

        $chat_id = $in_channel
            ? (int) trim((string) \get_option('rpmrdef_telegram_chat_id', ''))
            : $message->getChat()->getId();

        return Request::sendMessage([
            'chat_id'    => $chat_id,
            'text'       => \rpmrdef_telegram_help_text(),
            'parse_mode' => 'HTML',
        ]);
    }
}