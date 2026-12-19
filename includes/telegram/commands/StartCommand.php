<?php

namespace MrDefense\Telegram\Commands;

use Longman\TelegramBot\Commands\UserCommand;
use Longman\TelegramBot\Entities\ServerResponse;
use Longman\TelegramBot\Request;

/**
 * /start — boas-vindas + a mesma lista de comandos do /help.
 */
class StartCommand extends UserCommand
{
    protected $name        = 'start';
    protected $description = 'Boas-vindas e lista de comandos';
    protected $usage       = '/start';
    protected $version     = '1.0.0';

    public function execute(): ServerResponse
    {
        $message = $this->getMessage();

        return Request::sendMessage([
            'chat_id'    => $message->getChat()->getId(),
            'text'       => "👋 <b>Mr Defense Bot</b>\n\n" . \rpmrdef_telegram_help_text(),
            'parse_mode' => 'HTML',
        ]);
    }
}