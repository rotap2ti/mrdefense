<?php
// functions/rpmrdef_telegram_send_list.php
if (!defined('ABSPATH')) { exit; }

const RPMRDEF_TELEGRAM_PAGE_SIZE = 10;

/**
 * Monta (e envia ou edita) UMA página da lista de IPs ou links de uma lista
 * (white/black). Cada linha ganha seu próprio botão de exclusão; navegação
 * ◀ ▶ aparece só quando existe página anterior/seguinte.
 */
function rpmrdef_telegram_send_list(int $chat_id, string $entity, string $list, int $page = 1, ?int $message_id = null): void {
    global $wpdb;

    $config = rpmrdef_telegram_list_config($entity);
    if ($config === null) {
        return;
    }
    $list = ($list === 'white') ? 'white' : 'black';

    $total = (int) $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM `{$config['table']}` WHERE list = %s",
        $list
    ));

    $per_page  = RPMRDEF_TELEGRAM_PAGE_SIZE;
    $last_page = max(1, (int) ceil($total / $per_page));
    $page      = max(1, min($page, $last_page));
    $offset    = ($page - 1) * $per_page;

    $rows = $wpdb->get_results($wpdb->prepare(
        "SELECT * FROM `{$config['table']}` WHERE list = %s ORDER BY `{$config['date_col']}` DESC LIMIT %d OFFSET %d",
        $list,
        $per_page,
        $offset
    ));

    $emoji = ($list === 'white') ? '🟢' : '🔴';
    $titles = [
        'ip'   => ['white' => 'IPs Liberados',   'black' => 'IPs Bloqueados'],
        'link' => ['white' => 'Links Liberados', 'black' => 'Links Bloqueados'],
    ];
    $title = $titles[$entity][$list] ?? 'Lista';

    $lines = [sprintf('%s <b>%s</b> — página %d/%d (%d no total)', $emoji, $title, $page, $last_page, $total), ''];
    $keyboard_rows = [];

    if (empty($rows)) {
        $lines[] = '(nenhum registro)';
    } else {
        foreach ($rows as $i => $row) {
            $raw_value = ($entity === 'ip') ? $row->ip : $row->link;
            $value     = esc_html(mb_strimwidth((string) $raw_value, 0, 60, '…'));
            $date      = esc_html(mysql2date('d/m/Y H:i', $row->{$config['date_col']}));

            $extra = '';
            if ($entity === 'ip') {
                if ((string) ($row->range ?? '0') === '1') {
                    $extra .= ' | range';
                }
                if ($list === 'black') {
                    $extra .= sprintf(' | rep: %s | negado %sx', $row->reputation ?? '—', $row->cd ?? '0');
                }
            }

            $lines[] = sprintf('%d. <code>%s</code> — %s%s', $offset + $i + 1, $value, $date, $extra);

            $keyboard_rows[] = [[
                'text'          => '🗑 ' . mb_strimwidth((string) $raw_value, 0, 28, '…'),
                'callback_data' => sprintf('rpmrdef_del:%s:%d:%s:%d', $entity, (int) $row->id, $list, $page),
            ]];
        }
    }

    $nav_row = [];
    if ($page > 1) {
        $nav_row[] = ['text' => '◀ Anterior', 'callback_data' => sprintf('rpmrdef_list:%s:%s:%d', $entity, $list, $page - 1)];
    }
    if ($page < $last_page) {
        $nav_row[] = ['text' => 'Próxima ▶', 'callback_data' => sprintf('rpmrdef_list:%s:%s:%d', $entity, $list, $page + 1)];
    }
    if (!empty($nav_row)) {
        $keyboard_rows[] = $nav_row;
    }

    $payload = [
        'chat_id'    => $chat_id,
        'text'       => implode("\n", $lines),
        'parse_mode' => 'HTML',
    ];
    if (!empty($keyboard_rows)) {
        $payload['reply_markup'] = new \Longman\TelegramBot\Entities\InlineKeyboard(...$keyboard_rows);
    }

    if ($message_id !== null) {
        $payload['message_id'] = $message_id;
        \Longman\TelegramBot\Request::editMessageText($payload);
    } else {
        \Longman\TelegramBot\Request::sendMessage($payload);
    }
}

