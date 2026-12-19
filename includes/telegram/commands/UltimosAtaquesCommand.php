<?php

declare(strict_types=1);

namespace MrDefense\Telegram\Commands;

use Longman\TelegramBot\Commands\AdminCommand;
use Longman\TelegramBot\Entities\ServerResponse;

/** /ultimos_ataques — lista as cinco últimas tentativas registradas. */
class UltimosAtaquesCommand extends AdminCommand
{
    protected $name        = 'ultimos_ataques';
    protected $description = 'Lista os cinco ataques mais recentes';
    protected $usage       = '/ultimos_ataques';
    protected $version     = '1.0.0';

    public function execute(): ServerResponse
    {
        global $wpdb;

        $table = $wpdb->prefix . \RPMRDEF_TABLE_BATCHLOG;
        $rows  = $wpdb->get_results(
            "SELECT `ip`, `created_at`, `method`
             FROM `{$table}`
             ORDER BY `created_at` DESC, `id` DESC
             LIMIT 5"
        );

        if (!is_array($rows)) {
            return $this->replyToChat('⚠️ Não foi possível consultar os ataques registrados.');
        }

        if ($rows === []) {
            return $this->replyToChat('✅ Nenhuma tentativa registrada no Batch REST ou em requisições não autenticadas ao wp-admin.');
        }

        $lines = [
            '🚨 <b>Últimas tentativas registradas</b>',
            '<i>Batch REST e requisições não autenticadas ao wp-admin</i>',
            '',
        ];

        foreach ($rows as $index => $row) {
            $date = \get_date_from_gmt((string) $row->created_at, 'd/m/Y H:i:s');
            $lines[] = sprintf(
                '<b>%d.</b> IP: <code>%s</code> | Horário: <code>%s</code> | Método: <code>%s</code>',
                $index + 1,
                \esc_html((string) $row->ip),
                \esc_html((string) $date),
                \esc_html((string) $row->method)
            );
        }

        return $this->replyToChat(
            implode("\n", $lines),
            ['parse_mode' => 'HTML']
        );
    }
}
