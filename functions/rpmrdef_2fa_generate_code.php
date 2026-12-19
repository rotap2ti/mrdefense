<?php
// rpmrdef_2fa_generate_code.php
if (!defined('ABSPATH')) { exit; }

function rpmrdef_2fa_generate_code() {
    return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
}