<?php

namespace MrDefense\Telegram\Commands;

use Longman\TelegramBot\Commands\AdminCommand;
use Longman\TelegramBot\Entities\ServerResponse;
use Longman\TelegramBot\Request;

/**
 * /ips_bloqueados — lista paginada dos IPs na blacklist, com botão de
 * excluir por linha e reputação/contagem de negação exibidas.
 */
class IpsBloqueadosCommand extends AdminCommand
{
    protected $name        = 'ips_bloqueados';
    protected $description = 'Lista os IPs na blacklist';
    protected $usage       = '/ips_bloqueados';
    protected $version     = '1.0.0';

    public function execute(): ServerResponse
    {
        $message = $this->getMessage();
        \rpmrdef_telegram_send_list((int) $message->getChat()->getId(), 'ip', 'black', 1);

        return Request::emptyResponse();
    }
}
