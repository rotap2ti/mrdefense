<?php
if (!defined('ABSPATH')) { exit; }

add_action('admin_post_rpmrdef_ip_lists_csv_export', 'rpmrdef_ip_lists_csv_export');
add_action('admin_post_rpmrdef_ip_lists_csv_import', 'rpmrdef_ip_lists_csv_import');

function rpmrdef_ip_lists_csv_transcode(string $value, string $from, string $to): string|false {
    if (function_exists('iconv')) {
        $converted = @iconv($from, $to, $value);
        return is_string($converted) ? $converted : false;
    }
    if (function_exists('mb_convert_encoding')) {
        $converted = @mb_convert_encoding($value, $to, $from);
        return is_string($converted) ? $converted : false;
    }

    if ($from === 'UTF-16LE' && $to === 'UTF-8') {
        if ((strlen($value) % 2) !== 0) { return false; }
        $units = $value === '' ? [] : array_values(unpack('v*', $value));
        $utf8 = '';
        $length = count($units);
        for ($i = 0; $i < $length; $i++) {
            $codepoint = $units[$i];
            if ($codepoint >= 0xD800 && $codepoint <= 0xDBFF) {
                if (!isset($units[$i + 1]) || $units[$i + 1] < 0xDC00 || $units[$i + 1] > 0xDFFF) { return false; }
                $codepoint = 0x10000 + (($codepoint - 0xD800) << 10) + ($units[++$i] - 0xDC00);
            } elseif ($codepoint >= 0xDC00 && $codepoint <= 0xDFFF) {
                return false;
            }
            if ($codepoint <= 0x7F) {
                $utf8 .= chr($codepoint);
            } elseif ($codepoint <= 0x7FF) {
                $utf8 .= chr(0xC0 | ($codepoint >> 6)) . chr(0x80 | ($codepoint & 0x3F));
            } elseif ($codepoint <= 0xFFFF) {
                $utf8 .= chr(0xE0 | ($codepoint >> 12)) . chr(0x80 | (($codepoint >> 6) & 0x3F)) . chr(0x80 | ($codepoint & 0x3F));
            } else {
                $utf8 .= chr(0xF0 | ($codepoint >> 18)) . chr(0x80 | (($codepoint >> 12) & 0x3F)) . chr(0x80 | (($codepoint >> 6) & 0x3F)) . chr(0x80 | ($codepoint & 0x3F));
            }
        }
        return $utf8;
    }

    if ($from === 'UTF-8' && $to === 'UTF-16LE') {
        $utf16 = '';
        $length = strlen($value);
        for ($i = 0; $i < $length;) {
            $first = ord($value[$i++]);
            if ($first <= 0x7F) {
                $codepoint = $first;
            } elseif ($first >= 0xC2 && $first <= 0xDF) {
                if ($i >= $length) { return false; }
                $second = ord($value[$i++]);
                if (($second & 0xC0) !== 0x80) { return false; }
                $codepoint = (($first & 0x1F) << 6) | ($second & 0x3F);
            } elseif ($first >= 0xE0 && $first <= 0xEF) {
                if ($i + 1 >= $length) { return false; }
                $second = ord($value[$i++]);
                $third = ord($value[$i++]);
                if (($second & 0xC0) !== 0x80 || ($third & 0xC0) !== 0x80
                    || ($first === 0xE0 && $second < 0xA0) || ($first === 0xED && $second >= 0xA0)) { return false; }
                $codepoint = (($first & 0x0F) << 12) | (($second & 0x3F) << 6) | ($third & 0x3F);
            } elseif ($first >= 0xF0 && $first <= 0xF4) {
                if ($i + 2 >= $length) { return false; }
                $second = ord($value[$i++]);
                $third = ord($value[$i++]);
                $fourth = ord($value[$i++]);
                if (($second & 0xC0) !== 0x80 || ($third & 0xC0) !== 0x80 || ($fourth & 0xC0) !== 0x80
                    || ($first === 0xF0 && $second < 0x90) || ($first === 0xF4 && $second > 0x8F)) { return false; }
                $codepoint = (($first & 0x07) << 18) | (($second & 0x3F) << 12) | (($third & 0x3F) << 6) | ($fourth & 0x3F);
            } else {
                return false;
            }

            if ($codepoint <= 0xFFFF) {
                if ($codepoint >= 0xD800 && $codepoint <= 0xDFFF) { return false; }
                $utf16 .= pack('v', $codepoint);
            } else {
                $codepoint -= 0x10000;
                $utf16 .= pack('v', 0xD800 | ($codepoint >> 10)) . pack('v', 0xDC00 | ($codepoint & 0x3FF));
            }
        }
        return $utf16;
    }
    return false;
}

function rpmrdef_ip_lists_csv_redirect(string $result, array $extra = []): void {
    $url = add_query_arg(
        array_merge(['page' => 'mrdef-settings', 'rpmrdef_csv_result' => $result], $extra),
        admin_url('admin.php')
    );
    wp_safe_redirect($url);
    exit;
}

function rpmrdef_ip_lists_csv_export(): void {
    if (!current_user_can('manage_options')) {
        wp_die('Acesso negado.', '', ['response' => 403]);
    }
    check_admin_referer('rpmrdef_ip_lists_csv_export');

    global $wpdb;
    $ip_table = $wpdb->prefix . RPMRDEF_TABLE_IPCONTROL;
    $link_table = $wpdb->prefix . 'rpmrdef_links';
    $ip_rows = $wpdb->get_results("SELECT ip, list FROM {$ip_table} ORDER BY id ASC", ARRAY_A);
    if ($wpdb->last_error !== '') {
        wp_die('Não foi possível ler a whitelist e blacklist para exportação.');
    }
    $link_rows = $wpdb->get_results("SELECT link, list FROM {$link_table} ORDER BY id ASC", ARRAY_A);
    if ($wpdb->last_error !== '') {
        wp_die('Não foi possível ler as listas para exportação.');
    }

    $stream = fopen('php://temp', 'r+');
    if ($stream === false) {
        wp_die('Não foi possível preparar o arquivo CSV.');
    }
    fputcsv($stream, ['lista', 'valor'], ',', '"', '');
    foreach ($ip_rows as $row) {
        if (($row['list'] ?? '') === 'white') {
            fputcsv($stream, ['whitelist', (string) $row['ip']], ',', '"', '');
        } elseif (($row['list'] ?? '') === 'black') {
            fputcsv($stream, ['blacklist', (string) $row['ip']], ',', '"', '');
        }
    }
    foreach ($link_rows as $row) {
        if (($row['list'] ?? '') === 'white') {
            fputcsv($stream, ['links_liberados', (string) $row['link']], ',', '"', '');
        } elseif (($row['list'] ?? '') === 'black') {
            fputcsv($stream, ['links_proibidos', (string) $row['link']], ',', '"', '');
        }
    }
    rewind($stream);
    $csv_utf8 = stream_get_contents($stream);
    fclose($stream);
    $csv_utf16 = is_string($csv_utf8) ? rpmrdef_ip_lists_csv_transcode($csv_utf8, 'UTF-8', 'UTF-16LE') : false;
    if ($csv_utf16 === false) {
        wp_die('O servidor não conseguiu codificar o CSV em UTF-16 LE.');
    }

    $output = "\xFF\xFE" . $csv_utf16;
    nocache_headers();
    header('Content-Type: text/csv; charset=UTF-16LE');
    header('Content-Disposition: attachment; filename="mr-defense-listas.csv"');
    header('Content-Length: ' . strlen($output));
    echo $output;
    exit;
}

function rpmrdef_ip_lists_csv_decode(string $bytes): string|false {
    if (strlen($bytes) < 4 || substr($bytes, 0, 2) !== "\xFF\xFE") {
        return false;
    }
    $utf16_payload = substr($bytes, 2);
    if ((strlen($utf16_payload) % 2) !== 0) {
        return false;
    }
    $utf8 = rpmrdef_ip_lists_csv_transcode($utf16_payload, 'UTF-16LE', 'UTF-8');
    if ($utf8 === false || rpmrdef_ip_lists_csv_transcode($utf8, 'UTF-8', 'UTF-16LE') !== $utf16_payload) {
        return false;
    }
    return $utf8;
}

function rpmrdef_ip_lists_csv_validate_link(string $value): string|false {
    $value = trim($value);
    if ($value === '' || strlen($value) > 255 || preg_match('/[\x00-\x20\x7F]/', $value)) {
        return false;
    }
    $path = rpmrdef_is_valid_link($value);
    if ($path !== false) {
        return $path;
    }

    $url_candidate = preg_match('#^https?://#i', $value) ? $value : 'https://' . $value;
    $parts = parse_url($url_candidate);
    if (!is_array($parts) || !isset($parts['scheme'], $parts['host'])
        || !in_array(strtolower((string) $parts['scheme']), ['http', 'https'], true)
        || isset($parts['user']) || isset($parts['pass'])) {
        return false;
    }
    $host = strtolower(rtrim((string) $parts['host'], '.'));
    $labels = explode('.', $host);
    if (count($labels) < 2) {
        return false;
    }
    foreach ($labels as $label) {
        if ($label === '' || strlen($label) > 63 || !preg_match('/^[a-z0-9](?:[a-z0-9-]*[a-z0-9])?$/i', $label)) {
            return false;
        }
    }
    if (isset($parts['port']) && ((int) $parts['port'] < 1 || (int) $parts['port'] > 65535)) {
        return false;
    }
    return $value;
}

function rpmrdef_ip_lists_csv_parse(string $csv): array|false {
    $stream = fopen('php://temp', 'r+');
    if ($stream === false || fwrite($stream, $csv) === false) {
        if (is_resource($stream)) { fclose($stream); }
        return false;
    }
    rewind($stream);
    $header = fgetcsv($stream, null, ',', '"', '');
    if ($header !== ['lista', 'valor']) {
        fclose($stream);
        return false;
    }

    $records = [];
    $seen_ips = [];
    $seen_links = [];
    $row_number = 1;
    while (($row = fgetcsv($stream, null, ',', '"', '')) !== false) {
        $row_number++;
        if ($row === [null] || (count($row) === 1 && trim((string) $row[0]) === '')) {
            continue;
        }
        if (count($row) !== 2) {
            fclose($stream);
            return ['error' => 'invalid_row', 'line' => $row_number];
        }
        $kind = strtolower(trim((string) $row[0]));
        $value = trim((string) $row[1]);
        if ($value === '' || preg_match('/[\x00-\x1F\x7F]/', $value)) {
            fclose($stream);
            return ['error' => 'invalid_row', 'line' => $row_number];
        }

        if (in_array($kind, ['blacklist', 'whitelist'], true)) {
            $ip_kind = rpmrdef_is_valid_ips($value);
            if ($ip_kind === false) {
                fclose($stream);
                return ['error' => 'invalid_row', 'line' => $row_number];
            }
            if (isset($seen_ips[$value]) && $seen_ips[$value] !== $kind) {
                fclose($stream);
                return ['error' => 'invalid_row', 'line' => $row_number];
            }
            if (isset($seen_ips[$value])) {
                continue;
            }
            $seen_ips[$value] = $kind;
            $records[] = [
                'type' => 'ip',
                'value' => $value,
                'db_list' => $kind === 'whitelist' ? 'white' : 'black',
                'isblock' => $kind === 'whitelist' ? 'não' : 'sim',
                'range' => in_array($ip_kind, ['range', 'cidr'], true) ? '1' : '0',
            ];
            continue;
        }

        if (in_array($kind, ['links_liberados', 'links_proibidos'], true)) {
            $link = rpmrdef_ip_lists_csv_validate_link($value);
            if ($link === false) {
                fclose($stream);
                return ['error' => 'invalid_row', 'line' => $row_number];
            }
            $db_list = $kind === 'links_liberados' ? 'white' : 'black';
            $key = $db_list . "\0" . $link;
            if (isset($seen_links[$key])) {
                continue;
            }
            $seen_links[$key] = true;
            $records[] = ['type' => 'link', 'value' => $link, 'db_list' => $db_list];
            continue;
        }

        fclose($stream);
        return ['error' => 'invalid_row', 'line' => $row_number];
    }
    fclose($stream);
    return $records;
}

function rpmrdef_ip_lists_csv_import(): void {
    if (!current_user_can('manage_options')) {
        wp_die('Acesso negado.', '', ['response' => 403]);
    }
    check_admin_referer('rpmrdef_ip_lists_csv_import');

    $file = $_FILES['rpmrdef_ip_lists_csv_file'] ?? null;
    if (!is_array($file) || !isset($file['error'], $file['tmp_name'], $file['name'], $file['size'])
        || !is_scalar($file['error']) || !is_scalar($file['tmp_name']) || !is_scalar($file['name']) || !is_scalar($file['size'])
        || (int) $file['error'] !== UPLOAD_ERR_OK) {
        rpmrdef_ip_lists_csv_redirect('upload_failed');
    }
    if (strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION)) !== 'csv'
        || (int) ($file['size'] ?? 0) < 4 || (int) $file['size'] > 8 * 1024 * 1024
        || !is_uploaded_file((string) $file['tmp_name'])) {
        rpmrdef_ip_lists_csv_redirect('invalid_format');
    }
    $bytes = file_get_contents((string) $file['tmp_name']);
    $csv = is_string($bytes) ? rpmrdef_ip_lists_csv_decode($bytes) : false;
    if ($csv === false) {
        rpmrdef_ip_lists_csv_redirect('invalid_format');
    }
    $records = rpmrdef_ip_lists_csv_parse($csv);
    if ($records === false) {
        rpmrdef_ip_lists_csv_redirect('invalid_csv');
    }
    if (isset($records['error'])) {
        rpmrdef_ip_lists_csv_redirect((string) $records['error'], ['rpmrdef_csv_line' => absint($records['line'] ?? 0)]);
    }

    global $wpdb;
    $ip_table = $wpdb->prefix . RPMRDEF_TABLE_IPCONTROL;
    $link_table = $wpdb->prefix . 'rpmrdef_links';
    $existing_ips = $wpdb->get_results("SELECT id, ip, list, isblock, `range` FROM {$ip_table}", ARRAY_A);
    if ($wpdb->last_error !== '') {
        rpmrdef_ip_lists_csv_redirect('database_error');
    }
    $existing_links = $wpdb->get_results("SELECT link, list FROM {$link_table}", ARRAY_A);
    if ($wpdb->last_error !== '') {
        rpmrdef_ip_lists_csv_redirect('database_error');
    }
    $ip_map = [];
    foreach ($existing_ips as $row) {
        $ip_map[(string) $row['ip']] = $row;
    }
    $link_map = [];
    foreach ($existing_links as $row) {
        $link_map[(string) $row['list'] . "\0" . (string) $row['link']] = true;
    }

    $added = 0;
    $updated = 0;
    $skipped = 0;
    foreach ($records as $record) {
        if ($record['type'] === 'ip') {
            $ip = $record['value'];
            if (isset($ip_map[$ip])) {
                $existing = $ip_map[$ip];
                if ($existing['list'] === $record['db_list'] && $existing['isblock'] === $record['isblock'] && $existing['range'] === $record['range']) {
                    $skipped++;
                    continue;
                }
                $updated_result = $wpdb->update(
                    $ip_table,
                    ['list' => $record['db_list'], 'isblock' => $record['isblock'], 'range' => $record['range']],
                    ['id' => (int) $existing['id']],
                    ['%s', '%s', '%s'],
                    ['%d']
                );
                if ($updated_result === false) {
                    rpmrdef_ip_lists_csv_redirect('database_error');
                }
                $ip_map[$ip]['list'] = $record['db_list'];
                $ip_map[$ip]['isblock'] = $record['isblock'];
                $ip_map[$ip]['range'] = $record['range'];
                $updated++;
                continue;
            }
            if (!rpmrdef_db_add_ip($ip, $record['db_list'], $record['isblock'], $record['range'])) {
                rpmrdef_ip_lists_csv_redirect('database_error');
            }
            $ip_map[$ip] = ['id' => (int) $wpdb->insert_id, 'ip' => $ip, 'list' => $record['db_list'], 'isblock' => $record['isblock'], 'range' => $record['range']];
            $added++;
            continue;
        }

        $key = $record['db_list'] . "\0" . $record['value'];
        if (isset($link_map[$key])) {
            $skipped++;
            continue;
        }
        if (!rpmrdef_db_add_link($record['value'], $record['db_list'])) {
            rpmrdef_ip_lists_csv_redirect('database_error');
        }
        $link_map[$key] = true;
        $added++;
    }

    rpmrdef_ip_lists_csv_redirect('success', [
        'rpmrdef_csv_added' => $added,
        'rpmrdef_csv_updated' => $updated,
        'rpmrdef_csv_skipped' => $skipped,
    ]);
}
