<?php
// functions/rpmrdef_ip_valid_cidr.php
if (!defined('ABSPATH')) { exit; }

function rpmrdef_ip_valid_cidr($ip, $cidr) {

    /*
     * O formato CIDR obrigatoriamente precisa possuir "/".
     */
    if (strpos($cidr, '/') === false) {
        return false;
    }

    /*
     * Divide somente em duas partes:
     *
     * endereço da rede / máscara
     */
    $parts = explode('/', trim($cidr), 2);

    if (count($parts) !== 2) {
        return false;
    }

    $subnet = trim($parts[0]);
    $mask   = trim($parts[1]);

    /*
     * Validação do endereço IP da rede.
     */
    if (!filter_var($subnet, FILTER_VALIDATE_IP)) {
        return false;
    }

    /*
     * A máscara precisa ser exclusivamente numérica.
     */
    if ($mask === '' || !ctype_digit($mask)) {
        return false;
    }

    $mask = (int) $mask;

    /*
     * Converte os endereços para representação binária.
     *
     * IPv4 = 4 bytes
     * IPv6 = 16 bytes
     */
    $ip_bin     = inet_pton(trim($ip));
    $subnet_bin = inet_pton($subnet);

    if ($ip_bin === false || $subnet_bin === false) {
        return false;
    }

    /*
     * Não permite comparar IPv4 com IPv6.
     */
    if (strlen($ip_bin) !== strlen($subnet_bin)) {
        return false;
    }

    /*
     * Determina o tamanho do endereço.
     */
    $bits = strlen($ip_bin) * 8;

    /*
     * Máscara CIDR precisa estar dentro do limite
     * correspondente à família do endereço.
     *
     * IPv4: 0 - 32
     * IPv6: 0 - 128
     */
    if ($mask < 0 || $mask > $bits) {
        return false;
    }

    /*
     * Com máscara /0, qualquer IP da mesma família
     * pertence à rede.
     */
    if ($mask === 0) {
        return true;
    }

    /*
     * Quantidade de bytes completos da máscara.
     */
    $full_bytes = intdiv($mask, 8);

    /*
     * Quantidade de bits restantes.
     */
    $remaining_bits = $mask % 8;

    /*
     * Compara os bytes completos.
     */
    if ($full_bytes > 0) {

        if (
            substr($ip_bin, 0, $full_bytes) !==
            substr($subnet_bin, 0, $full_bytes)
        ) {
            return false;
        }
    }

    /*
     * Caso a máscara não termine exatamente em um byte,
     * compara os bits restantes.
     */
    if ($remaining_bits > 0) {

        $mask_byte = (0xFF << (8 - $remaining_bits)) & 0xFF;

        $ip_byte = ord($ip_bin[$full_bytes]);
        $subnet_byte = ord($subnet_bin[$full_bytes]);

        if (
            ($ip_byte & $mask_byte) !==
            ($subnet_byte & $mask_byte)
        ) {
            return false;
        }
    }

    return true;
}
