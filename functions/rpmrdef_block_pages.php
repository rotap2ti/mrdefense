<?php
// Static HTTP error pages. The request path only reads an existing file.
if (!defined('ABSPATH')) { exit; }

function rpmrdef_block_page_codes(): array
{
    return [400, 401, 403, 404, 405, 406, 408, 410, 413, 414, 415, 429, 431, 451, 500, 501, 502, 503, 504];
}

function rpmrdef_block_page_directory(): string
{
    return trailingslashit(RPMRDEF_PLUGIN_DIR) . 'block-pages';
}

function rpmrdef_block_page_path(int $code, bool $defaults = false): ?string
{
    if (!in_array($code, rpmrdef_block_page_codes(), true)) { return null; }
    $plugin_root = realpath(RPMRDEF_PLUGIN_DIR);
    if ($plugin_root === false) { return null; }
    $base = $plugin_root . DIRECTORY_SEPARATOR . 'block-pages';
    if (is_link($base)) { return null; }
    $expected_root = $base;
    if ($defaults) {
        $base .= DIRECTORY_SEPARATOR . 'defaults';
        if (is_link($base)) { return null; }
        $expected_root = $base;
    }
    $root = realpath($base);
    if ($root === false || !is_dir($root) || $root !== $expected_root) { return null; }
    $path = $root . DIRECTORY_SEPARATOR . $code . '.html';
    if (is_link($path)) { return null; }
    $resolved = realpath($path);
    if ($resolved !== false && dirname($resolved) !== $root) { return null; }
    return $path;
}

function rpmrdef_block_page_audit(string $action, int $code): void
{
    $user_id = function_exists('get_current_user_id') ? (int) get_current_user_id() : 0;
    error_log(sprintf('[Mr Defense][block-pages-audit] action=%s code=%d user_id=%d', $action, $code, $user_id));
}

function rpmrdef_render_block_page(int $code): bool
{
    $path = rpmrdef_block_page_path($code);
    if ($path === null || is_link($path) || !is_file($path) || !is_readable($path)) { return false; }
    $root = realpath(rpmrdef_block_page_directory());
    $resolved = realpath($path);
    if ($root === false || $resolved === false || dirname($resolved) !== $root) { return false; }

    status_header($code);
    header('Content-Type: text/html; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: no-referrer');
    header('Cache-Control: no-store, max-age=0');
    header("Content-Security-Policy: default-src 'none'; style-src 'self'; img-src 'self' https:; font-src 'self' https:; base-uri 'none'; form-action 'none'; frame-ancestors 'none'");
    readfile($resolved);
    return true;
}
