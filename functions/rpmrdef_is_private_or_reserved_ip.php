<?php 
// functions/rpmrdef_is_private_or_reserved_ip.php
if (!defined('ABSPATH')) { exit; }

function rpmrdef_is_private_or_reserved_ip($ip) {
    return !rpmrdef_is_public_ip($ip);
}
