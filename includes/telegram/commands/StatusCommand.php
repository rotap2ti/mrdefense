<?php

declare(strict_types=1);

namespace MrDefense\Telegram\Commands;

use Longman\TelegramBot\Commands\UserCommand;
use Longman\TelegramBot\Entities\ServerResponse;
use Longman\TelegramBot\Request;

/**
 * /status — mostra acessos distintos registrados nos três últimos meses.
 */
class StatusCommand extends UserCommand
{
    protected $name        = 'status';
    protected $description = 'Resumo mensal de IPs e navegadores distintos';
    protected $usage       = '/status';
    protected $version     = '3.0.0';

    public function execute(): ServerResponse
    {
        $months = $this->getMonthlyAccessStats();
        $lines  = [
            '🛡 <b>Mr Defense — análise de acessos</b>',
            '<i>IPs e navegadores distintos nos três últimos meses</i>',
            '',
        ];

        foreach ($months as $month) {
            $lines[] = '📅 <b>' . $month['label'] . '</b>';
            $lines[] = '🌐 IPs distintos: <b>' . $month['unique_ips'] . '</b>';
            $lines[] = '🧭 Navegadores distintos: <b>' . $month['unique_browsers'] . '</b>';
            $lines[] = '';
        }

        return $this->replyToChat(
            implode("\n", $lines),
            ['parse_mode' => 'HTML']
        );
    }

    /**
     * Returns the current calendar month and the two preceding months,
     * including months with no recorded requests.
     *
     * @return array<int, array{label: string, unique_ips: int, unique_browsers: int}>
     */
    private function getMonthlyAccessStats(): array
    {
        global $wpdb;

        $month_names = [
            1 => 'Janeiro',
            2 => 'Fevereiro',
            3 => 'Março',
            4 => 'Abril',
            5 => 'Maio',
            6 => 'Junho',
            7 => 'Julho',
            8 => 'Agosto',
            9 => 'Setembro',
            10 => 'Outubro',
            11 => 'Novembro',
            12 => 'Dezembro',
        ];

        $current_month = (new \DateTimeImmutable('now', \wp_timezone()))
            ->modify('first day of this month')
            ->setTime(0, 0, 0);
        $range_start = $current_month->modify('-2 months');
        $range_end   = $current_month->modify('+1 month');
        $table       = $wpdb->prefix . \RPMRDEF_TABLE_LOGR;

        $sql = "
            SELECT
                DATE_FORMAT(`data`, '%Y-%m') AS month_key,
                COUNT(DISTINCT NULLIF(TRIM(`ipv4`), '')) AS unique_ips,
                COUNT(DISTINCT NULLIF(TRIM(`browser`), '')) AS unique_browsers
            FROM `{$table}`
            WHERE `data` >= %s AND `data` < %s
            GROUP BY month_key
            ORDER BY month_key ASC
        ";

        $rows = $wpdb->get_results(
            $wpdb->prepare(
                $sql,
                $range_start->format('Y-m-d H:i:s'),
                $range_end->format('Y-m-d H:i:s')
            ),
            ARRAY_A
        );

        $stats_by_month = [];
        foreach (is_array($rows) ? $rows : [] as $row) {
            $stats_by_month[(string) $row['month_key']] = [
                'unique_ips'      => (int) $row['unique_ips'],
                'unique_browsers' => (int) $row['unique_browsers'],
            ];
        }

        $months = [];
        for ($offset = 0; $offset < 3; $offset++) {
            $month_date = $range_start->modify('+' . $offset . ' months');
            $month_key  = $month_date->format('Y-m');
            $stats      = $stats_by_month[$month_key] ?? [
                'unique_ips'      => 0,
                'unique_browsers' => 0,
            ];

            $months[] = [
                'label'           => $month_names[(int) $month_date->format('n')]
                    . ' de ' . $month_date->format('Y'),
                'unique_ips'      => $stats['unique_ips'],
                'unique_browsers' => $stats['unique_browsers'],
            ];
        }

        return $months;
    }
}
