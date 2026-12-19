<?php 
// functions/rpmrdef_check_request_and_block_if_needed.php
if (!defined('ABSPATH')) { exit; }

function rpmrdef_check_request_and_block_if_needed($ip) {

    if (!(int) get_option('rpmrdef_enabled', 0)) { return; }

    // Prioridade: Whitelist -> Blacklist -> Default
    if (rpmrdef_is_listed($ip, "white", "não")) { return; }
    if (rpmrdef_is_listed($ip, "black", "sim")) {
        rpmrdef_bruteforce_record_denial($ip);
        rpmrdef_die_blocked($ip, 'Blacklist', false, null, true);
    }

    // Reputação/Anonimato (placeholder de integração por API)
    if (get_option('rpmrdef_reputation_enabled', 0) && rpmrdef_reputation_high_risk($ip)) {
        rpmrdef_bruteforce_record_denial($ip);
        rpmrdef_die_blocked($ip, 'Reputação de IP alta');
    }
    if (get_option('rpmrdef_vpn_proxy_block_enabled', 0) && rpmrdef_is_vpn_or_proxy($ip)) {
        rpmrdef_bruteforce_record_denial($ip);
        rpmrdef_die_blocked($ip, 'VPN/Proxy detectado');
    }
    if (get_option('rpmrdef_allow_residential_only', 0) && !rpmrdef_is_residential($ip)) {
        rpmrdef_bruteforce_record_denial($ip);
        rpmrdef_die_blocked($ip, 'IP não residencial');
    }

    // Heurísticas
    $heur_reason = rpmrdef_should_block_by_heuristics();
    if ($heur_reason) {
        rpmrdef_bruteforce_record_denial($ip);
        rpmrdef_die_blocked($ip, $heur_reason ?: 'Heurística');
    }

    // Brute force / replay
    if (rpmrdef_bruteforce_should_block($ip)) {
        rpmrdef_die_blocked($ip, 'Escalonamento de penalidade');
    }
}
