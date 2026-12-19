<?php

namespace MrDefense\Telegram\Commands;

use Longman\TelegramBot\Commands\AdminCommand;
use Longman\TelegramBot\Entities\ServerResponse;
use Longman\TelegramBot\Request;

/**
 * /links_liberados — lista paginada dos links na whitelist.
 */
class LinksLiberadosCommand extends AdminCommand
{
    protected $name        = 'links_liberados';
    protected $description = 'Lista os links na whitelist';
    protected $usage       = '/links_liberados';
    protected $version     = '1.0.0';

    public function execute(): ServerResponse
    {
        $message = $this->getMessage();
        \rpmrdef_telegram_send_list((int) $message->getChat()->getId(), 'link', 'white', 1);

        return Request::emptyResponse();
    }
}
