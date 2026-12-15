<?php
// functions/mrdef_telegram_resolve_channel_name.php
if (!defined('ABSPATH')) { exit; }

function mrdef_telegram_resolve_channel_name(string $name): ?string {
    return match (strtolower(trim($name))) {
        'noticia', 
        'noticias',
        'news' => 'noticias',
        'alerta', 
        'alertas', 
        'alert'  => 'alertas',
        default => null,
    };
}

