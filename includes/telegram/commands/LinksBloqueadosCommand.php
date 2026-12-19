<?php

namespace MrDefense\Telegram\Commands;

use Longman\TelegramBot\Commands\AdminCommand;
use Longman\TelegramBot\Entities\ServerResponse;
use Longman\TelegramBot\Request;

/**
 * /links_bloqueados — lista paginada dos links na blacklist.
 */
class LinksBloqueadosCommand extends AdminCommand
{
    protected $name        = 'links_bloqueados';
    protected $description = 'Lista os links na blacklist';
    protected $usage       = '/links_bloqueados';
    protected $version     = '1.0.0';

    public function execute(): ServerResponse
    {
        $message = $this->getMessage();
        \rpmrdef_telegram_send_list((int) $message->getChat()->getId(), 'link', 'black', 1);

        return Request::emptyResponse();
    }
}
