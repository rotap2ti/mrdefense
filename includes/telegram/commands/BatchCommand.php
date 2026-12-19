<?php

declare(strict_types=1);

namespace MrDefense\Telegram\Commands;

use Longman\TelegramBot\Commands\UserCommand;
use Longman\TelegramBot\Entities\ServerResponse;

/** /batch — conta Batch REST e requisições não autenticadas ao wp-admin. */
class BatchCommand extends UserCommand
{
    protected $name        = 'batch';
    protected $description = 'Conta Batch REST e requisições não autenticadas ao wp-admin';
    protected $usage       = '/batch';
    protected $version     = '1.0.0';

    public function execute(): ServerResponse
    {
        $count = \rpmrdef_telegram_attack_count('batch');
        $text  = $count === null
            ? '⚠️ Não foi possível consultar os registros Batch REST/wp-admin.'
            : '📦 Batch REST e requisições não autenticadas ao wp-admin: <b>' . $count . '</b>';

        return $this->replyToChat($text, ['parse_mode' => 'HTML']);
    }
}
