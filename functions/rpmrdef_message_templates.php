<?php
if (!defined('ABSPATH')) { exit; }

function rpmrdef_message_types(): array {
    return [
        'ip_blacklist' => 'IP na blacklist',
        'blocked_page' => 'Página bloqueada',
        'reputation' => 'Reputação de IP',
        'abuseip' => 'AbuseIP',
        'vpn_proxy' => 'VPN ou proxy',
        'non_residential' => 'IP não residencial',
        'heuristic' => 'Heurística',
        'rate_limit' => 'Limite de requisições',
        'login_failure' => 'Falha de login e bloqueio após 3 tentativas',
        'two_factor' => 'Falha de código 2FA',
        'login_country' => 'Restrição geográfica do login',
        'firewall' => 'Outros bloqueios',
    ];
}

function rpmrdef_message_type_for_reason(string $reason): string {
    $reason = function_exists('mb_strtolower') ? mb_strtolower($reason, 'UTF-8') : strtolower($reason);
    if (strpos($reason, 'blacklist') !== false) return 'ip_blacklist';
    if (strpos($reason, 'brasil') !== false || strpos($reason, 'whitelist') !== false) return 'login_country';
    if (strpos($reason, 'página') !== false || strpos($reason, 'pagina') !== false) return 'blocked_page';
    if (strpos($reason, 'abuseip') !== false || strpos($reason, 'abuse ip') !== false) return 'abuseip';
    if (strpos($reason, 'reputação') !== false || strpos($reason, 'reputacao') !== false) return 'reputation';
    if (strpos($reason, 'vpn') !== false || strpos($reason, 'proxy') !== false) return 'vpn_proxy';
    if (strpos($reason, 'residencial') !== false) return 'non_residential';
    if (strpos($reason, 'heurística') !== false || strpos($reason, 'heuristica') !== false || strpos($reason, 'scanner') !== false || strpos($reason, 'user agent') !== false) return 'heuristic';
    if (strpos($reason, 'taxa') !== false || strpos($reason, 'requisições') !== false || strpos($reason, 'requisicoes') !== false || strpos($reason, '404') !== false || strpos($reason, 'escalonamento') !== false) return 'rate_limit';
    if (strpos($reason, '2fa') !== false || strpos($reason, 'código') !== false || strpos($reason, 'codigo') !== false) return 'two_factor';
    if (strpos($reason, 'login') !== false || strpos($reason, 'tentativas') !== false || strpos($reason, 'wp-login') !== false) return 'login_failure';
    return 'firewall';
}

function rpmrdef_message_values(string $ip, string $reason, string $type): array {
    $labels = rpmrdef_message_types();
    return [
        '{ip}' => $ip,
        '{reason}' => sanitize_text_field($reason),
        '{url}' => function_exists('rpmrdef_server_and_script') ? rpmrdef_server_and_script() : home_url((string) ($_SERVER['REQUEST_URI'] ?? '/')),
        '{date}' => current_time('mysql'),
        '{type}' => $labels[$type] ?? $labels['firewall'],
        '{abuseConfidenceScore}' => '',
    ];
}

function rpmrdef_message_for_channel(string $type, string $channel, array $values, string $fallback): string {
    $option = 'rpmrdef_message_' . $type . '_' . $channel;
    $message = trim((string) get_option($option, ''));
    if ($message === '') $message = $fallback;
    return strtr($message, $values);
}
