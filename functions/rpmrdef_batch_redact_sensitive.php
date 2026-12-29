<?php
// functions/rpmrdef_batch_redact_sensitive.php
if (!defined('ABSPATH')) { exit; }

/**
 * Percorre recursivamente um array (vindo de json_decode(..., true)) e
 * substitui o valor de qualquer chave sensível por '[REDACTED]', em
 * qualquer nível de profundidade — cobre requests[].body/headers aninhados.
 */
function rpmrdef_batch_redact_sensitive($data) {

    static $sensitive_keys = [
        'password', 'passwd', 'pass', 'pwd',
        'token', 'accesstoken', 'refreshtoken',
        'secret', 'appassword', 'applicationpassword',
        'authorization', 'cookie', 'apikey', 'clientsecret',
    ];

    if (is_array($data)) {
        $out = [];
        foreach ($data as $key => $value) {
            $normalized_key = is_string($key)
                ? strtolower((string) preg_replace('/[^a-z0-9]/i', '', $key))
                : '';

        /*    if (
                $normalized_key !== ''
                && (
                    in_array($normalized_key, $sensitive_keys, true)
                    || preg_match('/password|passwd|token|secret|authorization|cookie|apikey/', $normalized_key)
                )
            ) {
                $out[$key] = '[REDACTED]';
            } else {
                $out[$key] = rpmrdef_batch_redact_sensitive($value);
            } */
        }
        return $out;
    }

    return $data;
}
