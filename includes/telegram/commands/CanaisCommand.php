<?php

declare(strict_types=1);

namespace MrDefense\Telegram\Commands;

use Longman\TelegramBot\Commands\AdminCommand;
use Longman\TelegramBot\Entities\ServerResponse;

/**
 * /canais — lista os canais cadastrados no bot.
 *
 * Apenas lista chave, label e ID configurado — não faz chamadas
 * à API do Telegram (sem checagem de acesso/admin/permissão).
 */
class CanaisCommand extends AdminCommand
{
    protected $name = 'canais';
    protected $description = 'Listar os canais cadastrados no bot';
    protected $usage = '/canais';
    protected $version = '1.0.0';

    /**
     * Executa o comando /canais.
     */
    public function execute(): ServerResponse
    {
        $channels = [
            'noticias' => '📰 Notícias',
            'alertas'  => '🚨 Alertas',
        ];

        $lines = [
            '🛡 <b>Defense Bot</b>',
            '',
            '<b>CANAIS CADASTRADOS</b>',
            '',
        ];

        foreach ($channels as $key => $label) {
            $channelId   = \rpmrdef_telegram_channel_id($key);
            $configurado = $channelId !== null && $channelId !== '';

            $lines[] = $label;
            $lines[] = $configurado
                ? '└ 🆔 <code>' . $this->escapeHtml((string) $channelId) . '</code>'
                : '└ ⚪ Não configurado';
            $lines[] = '';
        }

        return $this->replyToChat(
            implode("\n", $lines),
            ['parse_mode' => 'HTML']
        );
    }

    /**
     * Escapa texto para utilização segura com parse_mode HTML.
     */
    private function escapeHtml(string $value): string
    {
        return htmlspecialchars(
            $value,
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );
    }
}