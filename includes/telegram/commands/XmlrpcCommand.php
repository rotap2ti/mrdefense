<?php

declare(strict_types=1);

namespace MrDefense\Telegram\Commands;

use Longman\TelegramBot\Commands\UserCommand;
use Longman\TelegramBot\Entities\ServerResponse;

/** /xmlrpc — mostra o total de requisições XML-RPC registradas. */
class XmlrpcCommand extends UserCommand
{
    protected $name        = 'xmlrpc';
    protected $description = 'Mostra a quantidade de tentativas XML-RPC';
    protected $usage       = '/xmlrpc';
    protected $version     = '1.0.0';

    public function execute(): ServerResponse
    {
        $count = \rpmrdef_telegram_attack_count('xmlrpc');
        $text  = $count === null
            ? '⚠️ Não foi possível consultar os registros XML-RPC.'
            : '🌐 Tentativas de ataque XML-RPC registradas: <b>' . $count . '</b>';

        return $this->replyToChat($text, ['parse_mode' => 'HTML']);
    }
}
