<?php 
// functions/rpmrdef_should_block_by_heuristics.php
if (!defined('ABSPATH')) { exit; }

function rpmrdef_should_block_by_heuristics() {

    if (!get_option('rpmrdef_enable_heuristics', 1)) { return null; }
    
    $sources = [];

    if (!empty($_SERVER['REQUEST_URI'])) {
        $sources[] = rawurldecode($_SERVER['REQUEST_URI']);
    }

    foreach (['GET' => $_GET, 'POST' => $_POST] as $method => $data) {
        foreach ($data as $k => $v) {
            if (is_scalar($v)) {
                $sources[] = $k . '=' . (string) $v;
            } else {
                $sources[] = $k . '=' . wp_json_encode($v);
            }
        }
    }

    $haystack = strtolower(implode('&', $sources));
    $haystack = strtolower(rawurldecode($haystack));
    $level = get_option('rpmrdef_heuristic_level', 'midl');
    if (!in_array($level, ['easy', 'midl', 'high'], true)) $level = 'midl';

    /*
     |--------------------------------------------------------------------------
     | 2. Padrões de Ataque (Payload)
     |--------------------------------------------------------------------------
     */
    $patterns = [

        // SQL Injection
        '/\bunion\s+select\b/',
        '/\bor\s+1\s*=\s*1\b/',
        '/\bselect\b.+\bfrom\b/',
        '/\binformation_schema\b/',
        '/\bsleep\s*\(/',
        '/\bbenchmark\s*\(/',

        // XSS
        '/<\s*script\b/',
        '/javascript\s*:/',
        '/onerror\s*=/',
        '/onload\s*=/',
        '/%3cscript%3e/',

        // Path Traversal / LFI
        '/\.\.\/+/',
        '/etc\/passwd/',
        '/boot\.ini/',
        '/proc\/self\/environ/',

        // Command Injection
        '/;\s*(ls|cat|whoami|id|uname)\b/',
        '/\|\s*(ls|cat|whoami|id|uname)\b/',
        '/\$\(.+\)/',

        // PHP Injection
        '/<\?php/',
        '/\b(eval|assert|base64_decode|shell_exec)\b\s*\(/',

        // Serialization / Object Injection
        '/O:\d+:"/',
        '/a:\d+:{/',

        // SSRF / URL Injection
        '/https?:\/\/(localhost|127\.0\.0\.1)/',
        '/https?:\/\/(localhost|127\.0\.0\.0)/',
        '/file:\/\//',
    ];

    if ($level === 'easy') {
        $patterns = array_slice($patterns, 0, 7);
    } elseif ($level === 'midl') {
        $patterns = array_slice($patterns, 0, 15);
    }

    foreach ($patterns as $pattern) {
        if (preg_match($pattern, $haystack)) {
            return 'Heurística: payload malicioso detectado';
        }
    }
    
    if (get_option('rpmrdef_enable_useragent_filter', 1)) {

        $ua = strtolower($_SERVER['HTTP_USER_AGENT'] ?? '');

        if ($ua === '' && $level === 'high') {
            return 'User-Agent ausente';
        }

        $bad_agents = [
            'curl', 'wget', 'python', 'httpclient',
            'nikto', 'sqlmap', 'wpscan',
            'masscan', 'nmap', 'zgrab',
            'fuzzer', 'dirbuster', 'gobuster'
        ];

        if ($level === 'easy') $bad_agents = ['sqlmap', 'wpscan', 'nikto', 'masscan', 'nmap'];
        foreach ($bad_agents as $agent) {
            if (strpos($ua, $agent) !== false) {
                return 'Ferramenta de varredura detectada';
            }
        }
    }
    
    $sensitive_files = [
        '.env', '.git', '.svn',
        'wp-config.php', 'phpinfo.php',
        'config.php', '.htaccess'
    ];

    foreach ($sensitive_files as $file) {
        if (strpos($haystack, $file) !== false) {
            return 'Tentativa de acesso a arquivo sensível';
        }
    }
    
    if (function_exists('is_404') && is_404()) {

        $ip  = rpmrdef_get_client_ip();
        $key = 'rpmrdef_404_' . md5($ip);

        $count = (int) get_transient($key);
        $count++;

        set_transient($key, $count, HOUR_IN_SECONDS);

        $not_found_threshold = ['easy' => 30, 'midl' => 20, 'high' => 12][$level];
        if ($count >= $not_found_threshold) {
            return 'Scanner detectado (404 em massa)';
        }
    }
    
    $ip        = rpmrdef_get_client_ip();
    $rate_key = 'rpmrdef_rate_' . md5($ip);

    $hits = (int) get_transient($rate_key);
    $hits++;

    set_transient($rate_key, $hits, 60);

    $rate_threshold = ['easy' => 120, 'midl' => 80, 'high' => 50][$level];
    if ($hits >= $rate_threshold) {
        return 'Anomalia de taxa de requisições';
    }

    return null;
}
