<?php 
// functions/rpmrdef_check_local_httponly_cookies.php
if (!defined('ABSPATH')) { exit; }

function rpmrdef_check_local_httponly_cookies() {

    $card_title = '🔒 HTTP Only Local';

    // Cache ini_get (performance)
    $ini = [
        'httponly'  => (int) ini_get('session.cookie_httponly'),
        'onlycook'  => (int) ini_get('session.use_only_cookies'),
        'secure'    => (int) ini_get('session.cookie_secure'),
        'samesite'  => PHP_VERSION_ID >= 70300 ? ini_get('session.cookie_samesite') : null,
    ];
    
    if (headers_sent()) {
        $items = [
            'HTTP Only'      => $ini['httponly'],
            'Only Cookies'   => $ini['onlycook'],
            'Cookies Secure' => is_ssl() ? $ini['secure'] : null,
            'Cookies Strict' => $ini['samesite'] !== null
                ? (strcasecmp($ini['samesite'], 'Strict') === 0)
                : null,
        ];

        echo '<div class="card h-100">
                <div class="card-header bg-dark text-white">' . $card_title . '</div>
                <div class="card-body">
                <h5 class="card-title"><strong>SEGURO:</strong></h5><p class="card-text">';

        foreach ($items as $label => $ok) {
            if ($ok === null) {
                echo '<br><span class="text-warning">' . esc_html($label) . ': indisponível</span>';
            } elseif ($ok) {
                echo '<br><span class="text-primary">' . esc_html($label) . ' Enabled</span>';
            } else {
                echo '<br><span class="text-danger">' . esc_html($label) . ' Disabled</span>';
            }
        }

        echo '</p></div></div>';
        return;
    }
    
    $cookies = array_filter(
        headers_list(),
        fn($h) => stripos($h, 'Set-Cookie:') === 0
    );

    if (!$cookies) {
        echo '<div class="card text-white bg-warning h-100">
                <div class="card-header">' . $card_title . '</div>
                <div class="card-body">
                    <h5 class="card-title">Nenhum cookie foi emitido nesta requisição.</h5>
                </div>
              </div>';
        return;
    }

    foreach ($cookies as $header) {

        $cookie = trim(substr($header, 11));
        $safe   = esc_html($cookie);
        $safeok = stripos($cookie, 'httponly') !== false;

        echo '<div class="card h-100 ' . ($safeok ? 'text-white bg-info' : 'text-white bg-danger') . '">
                <div class="card-header">' . $card_title . '</div>
                <div class="card-body">
                    <h5 class="card-title"><strong>' . ($safeok ? 'SEGURO' : 'VULNERÁVEL') . ':</strong></h5>
                    <p class="card-text">
                        Cookie ' . ($safeok ? 'com' : 'sem') . ' flag <code>HttpOnly</code>:<br>
                        <code>' . $safe . '</code>
                    </p>
                </div>
              </div>';
    }
}
