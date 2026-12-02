<?php 
// functions/mrdef_register_support_page.php
if (!defined('ABSPATH')) { exit; }

function mrdef_register_support_page() {
    add_submenu_page( 'mr-defense', 'Suporte - Mr Defense', 'Suporte', 'manage_options', 'mrdef-support', 'mrdef_render_support_page' );
}
