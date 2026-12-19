<?php

namespace MrDefense\Telegram\Commands;

use Longman\TelegramBot\Commands\AdminCommand;
use Longman\TelegramBot\Entities\ServerResponse;
use Longman\TelegramBot\Request;

/**
 * /painel — envia ou atualiza o painel único de liga/desliga das proteções.
 * AdminCommand: só executa pra quem foi habilitado via enableAdmin() em
 * bootstrap.php, e só em chat privado (private_only=true herdado).
 */
class PainelCommand extends AdminCommand
{
    protected $name        = 'painel';
    protected $description = 'Liga/desliga cada proteção do Mr Defense';
    protected $usage       = '/painel';
    protected $version     = '1.0.0';

    public function execute(): ServerResponse
    {
        $message = $this->getMessage();
        \rpmrdef_telegram_send_panel((int) $message->getChat()->getId());

        return Request::emptyResponse();
    }
}
