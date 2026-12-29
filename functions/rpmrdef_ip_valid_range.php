<?php
// functions/rpmrdef_ip_valid_range.php
if (!defined('ABSPATH')) { exit; }

function rpmrdef_ip_valid_range($ip, $range_str) {

    /*
     * Exemplo:
     *
     * 192.168.1.1 - 192.168.1.255
     *
     * O limite de 2 partes impede que conteúdos adicionais
     * sejam interpretados como parte da faixa.
     */
    $range_str = preg_replace('/\s+/', '', trim($range_str));
    $parts = array_map(
        'trim',
        explode('-', trim($range_str), 2)
    );

    if (count($parts) !== 2) {
        return false;
    }

    $start_ip = $parts[0];
    $end_ip   = $parts[1];

    /*
     * Valida os três endereços.
     */
    if (
        !filter_var($ip, FILTER_VALIDATE_IP) ||
        !filter_var($start_ip, FILTER_VALIDATE_IP) ||
        !filter_var($end_ip, FILTER_VALIDATE_IP)
    ) {
        return false;
    }

    /*
     * Converte para representação binária.
     *
     * IPv4 = 4 bytes
     * IPv6 = 16 bytes
     */
    $start  = inet_pton($start_ip);
    $end    = inet_pton($end_ip);
    $needle = inet_pton($ip);

    if ($start === false || $end === false || $needle === false) {
        return false;
    }

    /*
     * Não permite comparar IPv4 com IPv6.
     */
    if (
        strlen($start) !== strlen($end) ||
        strlen($needle) !== strlen($start)
    ) {
        return false;
    }

    /*
     * Verifica se a faixa está na ordem correta.
     *
     * Exemplo válido:
     *
     * 192.168.1.10 - 192.168.1.100
     *
     * Exemplo inválido:
     *
     * 192.168.1.100 - 192.168.1.10
     */
    if (strcmp($start, $end) > 0) {
        return false;
    }

    /*
     * Comparação binária.
     *
     * O resultado só é positivo se:
     *
     * start <= needle <= end
     */
    return (
        strcmp($needle, $start) >= 0 &&
        strcmp($needle, $end) <= 0
    );
}
