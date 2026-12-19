<?php

namespace MrDefense\Telegram\Commands;

use Longman\TelegramBot\Commands\UserCommand;
use Longman\TelegramBot\Entities\ServerResponse;
use Longman\TelegramBot\Request;

/**
 * Sobrescreve o "generic" padrão da lib (dispara quando a mensagem é um
 * /comando que não existe). SystemCommand roda pra QUALQUER remetente,
 * então a checagem de admin é feita aqui dentro — estranho à parte, fica
 * em silêncio; o admin recebe a dica de usar /start.
 */
class GenericCommand extends UserCommand
{
    protected $name        = 'generic';
    protected $description = 'Comando não reconhecido';
    protected $version     = '1.0.0';

    public function execute(): ServerResponse
    {
        $message = $this->getMessage();

        // Respostas de caminho começadas por / (ex.: /wp-admin/) são
        // encaminhadas pela biblioteca como comando desconhecido.
        if ($message && rpmrdef_telegram_handle_add_conversation($message)) {
            return Request::emptyResponse();
        }

        if ($message && $this->getTelegram()->isAdmin()) {
            return Request::sendMessage([
                'chat_id' => $message->getChat()->getId(),
                'text'    => '❓ Comando não reconhecido. Use /start para ver os comandos disponíveis.',
            ]);
        }

        return Request::emptyResponse();
    }
}
