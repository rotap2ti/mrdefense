<?php

declare(strict_types=1);

namespace MrDefense\Telegram\Commands;

use Longman\TelegramBot\Commands\UserCommand;
use Longman\TelegramBot\Entities\ServerResponse;

/** /bruteforce — mostra o total de tentativas de força bruta registradas. */
class BruteforceCommand extends UserCommand
{
    protected $name        = 'bruteforce';
    protected $description = 'Mostra a quantidade de tentativas de força bruta';
    protected $usage       = '/bruteforce';
    protected $version     = '1.0.0';

    public function execute(): ServerResponse
    {
        $count = \rpmrdef_telegram_attack_count('bruteforce');
        $text  = $count === null
            ? '⚠️ Não foi possível consultar os registros de força bruta.'
            : '🔐 Tentativas de força bruta registradas: <b>' . $count . '</b>';

        return $this->replyToChat($text, ['parse_mode' => 'HTML']);
    }
}
