<?php 
// functions/rpmrdef_is_residential.php
if (!defined('ABSPATH')) { exit; }

function rpmrdef_is_residential(string $ip): bool {
    
    if (
        !filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        )
    ) {
        return false;
    }

    $proxy_headers = [
        'HTTP_VIA',
        'HTTP_X_FORWARDED_FOR',
        'HTTP_X_FORWARDED',
        'HTTP_FORWARDED',
        'HTTP_CLIENT_IP',
        'HTTP_PROXY_CONNECTION'
    ];

    foreach ($proxy_headers as $header) {
        if (!empty($_SERVER[$header])) {
            return false;
        }
    }
    
    $api_key = '370583-6k9c76-318056-4gp398';
    
    $endpoint = "https://proxycheck.io/v2/{$ip}?key={$api_key}&asn=1&vpn=1";
    
    $context = stream_context_create([
        'http' => [
            'method'  => 'GET',
            'timeout' => 4,
            'header'  => RPMRDEF_ACCESS_CURL . "\r\n"
        ]
    ]);

    $response = @file_get_contents($endpoint, false, $context);

    if ($response === false) {
        return false;
    }

    $json = json_decode($response, true);

    if (!is_array($json) || empty($json[$ip])) {
        return false;
    }

    $data = $json[$ip];

    if (
        isset($data['proxy']) &&
        $data['proxy'] === 'yes'
    ) {
        return false;
    }
    
    if (!empty($data['organisation'])) {
        $org = strtolower($data['organisation']);

        $datacenter_keywords = [

            /* === Cloud Providers Globais === */
            'amazon',       'aws',          'amazon.com',
            'google',       'google cloud', 'gcp',
            'microsoft',    'azure',        'oracle',
            'oracle cloud', 'ibm',          'ibm cloud',
            'alibaba',      'alicloud',     'tencent',
            'huaweicloud',
        
            /* === VPS / Hosting / Infraestrutura === */
            'digitalocean', 'linode',       'ovh',
            'ovhcloud',     'hetzner',      'vultr',
            'upcloud',      'scaleway',     'contabo',
            'hostinger',    'dreamhost',    'bluehost',
            'godaddy',      'hostgator',    'namecheap',
            'inmotion',     'liquidweb',
        
            /* === CDN / Edge / Security === */
            'cloudflare',   'fastly',       'akamai',
            'incapsula',    'imperva',      'stackpath',
            'sucuri',       'edgio',        'limelight',
        
            /* === Datacenter / Colocation === */
            'equinix',      'interxion',    'digital realty',   
            'cyrusone',     'coreSite',     'iron mountain',    
            'ntt',          'telehouse',    'switch',
            'qts',          'kddi',
        
            /* === Provedores Corporativos / Telecom === */
            'level 3',      'lumen',        'cogent',
            'centurylink',  'zayo',         'verizon business',
            'att services', 'gtt',          'ntt communications',
        
            /* === Anti-DDoS / Segurança === */
            'radware',      'f5 networks',  'arbor networks',
            'checkpoint',   'fortinet',     'palo alto',
        
            /* === Termos Técnicos Genéricos === */
            'cloud',        'hosting',      'virtualization',
            'host',         'server',       'network services',
            'vps',          'vm',           'managed services',
            'virtual',      'datacenter',   'data center',
            'datacentre',   'colocation',   'colo',
            'bare metal',   'dedicated',    'infrastructure',
            'it services'
        ];

        foreach ($datacenter_keywords as $keyword) {
            if (strpos($org, $keyword) !== false) {
                return false;
            }
        }
    }
    
    return true;
}
