<?php
// functions/rpmrdef_is_listed.php
if (!defined('ABSPATH')) { exit; }

function rpmrdef_is_listed($ip, $listed, $isblock) {

    global $wpdb;

    /*
     * Valida o IP informado.
     * FILTER_VALIDATE_IP aceita IPv4 e IPv6.
     */
    if (!filter_var($ip, FILTER_VALIDATE_IP)) {
        return false;
    }

    $table = $wpdb->prefix . RPMRDEF_TABLE_IPCONTROL;

    /*
     * Cache por requisição.
     *
     * Evita executar novamente a mesma consulta ao banco
     * caso a função seja chamada várias vezes com os mesmos
     * parâmetros durante a mesma requisição.
     */
    static $cache = array();

    $cache_key = md5(serialize(array($ip, $listed, $isblock)));

    if (array_key_exists($cache_key, $cache)) return $cache[$cache_key];
    else {
        $exact = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT id FROM {$table} WHERE ip = %s AND list = %s AND isblock = %s LIMIT 1",
                $ip,
                $listed,
                $isblock
            )
        );

        if ($exact) {
            $cache[$cache_key] = true;
            return true;
        }
        // Check only range-like entries after the indexed exact-IP lookup.
        $rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT ip FROM {$table} WHERE list = %s AND isblock = %s AND (`range` = '1' OR ip LIKE %s OR ip LIKE %s)",
                $listed,
                $isblock,
                '%/%',
                '%-%'
            )
        );

    }

    if (empty($rows)) {
        $cache[$cache_key] = false;
        return false;
    }

    foreach ($rows as $row) {

        /*
         * Garante que a propriedade exista e tenha conteúdo.
         */
        if (!isset($row->ip) || !is_string($row->ip)) {
            continue;
        }

        /*
         * Remove espaços existentes na entrada.
         * Mantém compatibilidade com os formatos atuais:
         *
         * 192.168.1.1
         * 192.168.1.0/24
         * 192.168.1.1 - 192.168.1.255
         */
        $candidate = trim($row->ip);

        if ($candidate === '') {
            continue;
        }

        /*
         * IP individual.
         */
        if (filter_var($candidate, FILTER_VALIDATE_IP)) {

            /*
             * Evita comparação entre representações diferentes
             * de IPv4/IPv6.
             */
            if (inet_pton($candidate) === inet_pton($ip)) {
                return true;
            }

            continue;
        }

        /*
         * Rede CIDR.
         */
        if (strpos($candidate, '/') !== false) {

            if (rpmrdef_ip_valid_cidr($ip, $candidate)) {
                $cache[$cache_key] = true;
                return true;
            }

            continue;
        }

        /*
         * Faixa de IP.
         */
        if (strpos($candidate, '-') !== false) {

            if (rpmrdef_ip_valid_range($ip, $candidate)) {
                $cache[$cache_key] = true;
                return true;
            }
        }
    }

    $cache[$cache_key] = false;
    return false;
}
