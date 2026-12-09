<?php 
// functions/mrdef_check_request_and_block_if_needed.php
if (!defined('ABSPATH')) { exit; }

function mrdef_check_request_and_block_if_needed($ip) {

    if (!(int) get_option('mrdef_enabled', 0)) { return; }

    // Prioridade: Whitelist -> Blacklist -> Default
    if (mrdef_is_listed($ip, "white", "não")) { return; }
    if (mrdef_is_listed($ip, "black", "sim")) {
        mrdef_bruteforce_record_denial($ip);
        mrdef_die_blocked($ip, 'Blacklist', false, null, true);
    }

    // Reputação/Anonimato (placeholder de integração por API)
    if (get_option('mrdef_reputation_enabled', 0) && mrdef_reputation_high_risk($ip)) {
        mrdef_bruteforce_record_denial($ip);
        mrdef_die_blocked($ip, 'Reputação de IP alta');
    }
    if (get_option('mrdef_vpn_proxy_block_enabled', 0) && mrdef_is_vpn_or_proxy($ip)) {
        mrdef_bruteforce_record_denial($ip);
        mrdef_die_blocked($ip, 'VPN/Proxy detectado');
    }
    if (get_option('mrdef_allow_residential_only', 0) && !mrdef_is_residential($ip)) {
        mrdef_bruteforce_record_denial($ip);
        mrdef_die_blocked($ip, 'IP não residencial');
    }

    // Heurísticas
    $heur_reason = mrdef_should_block_by_heuristics();
    if ($heur_reason) {
        mrdef_bruteforce_record_denial($ip);
        mrdef_die_blocked($ip, $heur_reason ?: 'Heurística');
    }

    // Brute force / replay
    if (mrdef_bruteforce_should_block($ip)) {
        mrdef_die_blocked($ip, 'Escalonamento de penalidade');
    }
}
