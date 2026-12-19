<?php

namespace MrDefense\Telegram\Commands;

use Longman\TelegramBot\Commands\AdminCommand;
use Longman\TelegramBot\Entities\ServerResponse;
use Longman\TelegramBot\Request;

/**
 * /ips_liberados — lista paginada dos IPs na whitelist, com botão de excluir
 * por linha (a engine de verdade está em includes/telegram/lists.php).
 */
class IpsLiberadosCommand extends AdminCommand
{
    protected $name        = 'ips_liberados';
    protected $description = 'Lista os IPs na whitelist';
    protected $usage       = '/ips_liberados';
    protected $version     = '1.0.0';

    public function execute(): ServerResponse
    {
        $message = $this->getMessage();
        \rpmrdef_telegram_send_list((int) $message->getChat()->getId(), 'ip', 'white', 1);

        return Request::emptyResponse();
    }
}
