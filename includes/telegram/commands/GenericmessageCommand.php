<?php

namespace MrDefense\Telegram\Commands;

use Longman\TelegramBot\Commands\SystemCommand;
use Longman\TelegramBot\Entities\ServerResponse;
use Longman\TelegramBot\Request;

/**
 * Sobrescreve o "genericmessage" padrão da lib (dispara quando a mensagem
 * é texto solto, sem "/" na frente). Mesma lógica do GenericCommand: só
 * responde se for o admin.
 */
class GenericmessageCommand extends SystemCommand
{
    protected $name        = 'genericmessage';
    protected $description = 'Texto sem comando reconhecido';
    protected $version     = '1.0.0';

    public function execute(): ServerResponse
    {
        $message = $this->getMessage();

        if ($message && \rpmrdef_telegram_handle_add_conversation($message)) {
            return Request::emptyResponse();
        }

        if ($message && $this->getTelegram()->isAdmin()) {
            return Request::sendMessage([
                'chat_id' => $message->getChat()->getId(),
                'text'    => '❓ Comando executado não reconhecido. Use /start para ver os comandos disponíveis.',
            ]);
        }

        return Request::emptyResponse();
    }
}
