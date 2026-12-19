<?php
// functions/rpmrdef_telegram_parse_add_args.php
if (!defined('ABSPATH')) { exit; }

/**
 * "/add_ip 1.2.3.4 white" ou "/add_link (/pagina?id=1) black" — aceita o
 * valor entre parênteses opcionalmente, já que ambas as formas apareceram
 * como exemplo. Retorna [valor, 'white'|'black'] ou null se mal formado.
 */
function rpmrdef_telegram_parse_add_args(string $text): ?array {
    $parts = preg_split('/\s+/', trim($text)) ?: [];
    if (count($parts) < 3) {
        return null;
    }

    $value = trim($parts[1], '()');
    $list  = strtolower($parts[2]);

    if ($value === '' || ($list !== 'white' && $list !== 'black')) {
        return null;
    }

    return [$value, $list];
}

