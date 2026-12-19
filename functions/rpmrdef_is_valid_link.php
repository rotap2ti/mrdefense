<?php

declare(strict_types=1);

// Sugestão de local: includes/db/mrdef-links-db.php
// Ajuste o caminho conforme a estrutura real do seu plugin.
if (!defined('ABSPATH')) { exit; }

/**
 * Valida e normaliza um link/host informado pelo admin.
 * Aceita com ou sem esquema (http/https). Retorna a string normalizada
 * (sem barra final) ou false se o formato não for aceitável.
 *
 * Observação: exige um host no formato "algo.tld" — não valida
 * "localhost" nem hosts sem ponto de propósito, já que o uso aqui é
 * bloquear/liberar por domínio de origem (Referer) real.
 */

function rpmrdef_is_valid_link(string $value): string|false
{
    $value = trim($value);

    if ($value === '' || strlen($value) > 255) {
        return false;
    }

    /*
     * O valor deve ser somente um caminho relativo,
     * obrigatoriamente iniciado por "/".
     */
    if ($value[0] !== '/') {
        return false;
    }

    /*
     * Não permite URLs completas.
     */
    if (preg_match('#^[a-z][a-z0-9+\-.]*://#i', $value)) {
        return false;
    }

    /*
     * Não permite protocolos ou esquemas.
     */
    if (str_contains($value, '://')) {
        return false;
    }

    /*
     * Evita caminhos contendo "//".
     */
    if (str_contains($value, '//')) {
        return false;
    }

    /*
     * Evita tentativa de sair do diretório através
     * de "../".
     */
    if (preg_match('#(?:^|/)\.\.(?:/|$)#', $value)) {
        return false;
    }

    /*
     * Evita "./" desnecessário.
     */
    if (preg_match('#(?:^|/)\.(?:/|$)#', $value)) {
        return false;
    }

    /*
     * Permite somente caracteres normalmente utilizados
     * em caminhos de URL.
     */
    if (!preg_match(
        '#^/[a-z0-9._~!$&\'()*+,;=:@%/\-?]*$#i',
        $value
    )) {
        return false;
    }

    return $value;
}

/*
function rpmrdef_is_valid_link(string $value): string|false
{
    $value = trim($value);

    if ($value === '' || strlen($value) > 255) {
        return false;
    }

    $probe = str_contains($value, '://') ? $value : 'http://' . $value;
    $parts = wp_parse_url($probe);

    if (!is_array($parts) || empty($parts['host'])) {
        return false;
    }

    if (!preg_match('/^[a-z0-9.-]+\.[a-z]{2,}$/i', $parts['host'])) {
        return false;
    }

    return rtrim($value, '/');
}
*/