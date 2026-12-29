<?php 
// functions/rpmrdef_is_public_ip.php
if (!defined('ABSPATH')) { exit; }

function rpmrdef_is_public_ip($ip) {
    return \Longman\IPTools\Ip::isValid($ip) && filter_var(
        $ip,
        FILTER_VALIDATE_IP,
        FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
    ) !== false;
}
