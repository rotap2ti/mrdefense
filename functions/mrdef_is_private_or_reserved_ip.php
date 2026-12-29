<?php 
// functions/mrdef_is_private_or_reserved_ip.php
if (!defined('ABSPATH')) { exit; }

function mrdef_is_private_or_reserved_ip($ip) {
    return !mrdef_is_public_ip($ip);
}
