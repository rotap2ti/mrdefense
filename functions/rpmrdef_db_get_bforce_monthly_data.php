<?php 
// functions/rpmrdef_db_get_bforce_monthly_data.php
if (!defined('ABSPATH')) { exit; }

function rpmrdef_db_get_bforce_monthly_data() {


    global $wpdb;
    $table = $wpdb->prefix . RPMRDEF_TABLE_BFORCE;
    
    $sql = "
        SELECT
            YEAR(`data`)  AS ano,
            MONTH(`data`) AS mes,
            COUNT(`id`)   AS total
        FROM {$table}
        WHERE `data` >= DATE_FORMAT(
            DATE_SUB(CURDATE(), INTERVAL 11 MONTH),
            '%Y-%m-01'
        )
        GROUP BY ano, mes
    ";

    $results = $wpdb->get_results($sql, ARRAY_A);

    // Indexa resultados por "YYYY-MM"
    $db_data = [];
    foreach ($results as $row) {
        $key = sprintf('%04d-%02d', $row['ano'], $row['mes']);
        $db_data[$key] = (int) $row['total'];
    }
    
    $output = [];
    $current = new DateTime('first day of this month');

    // Volta 11 meses para iniciar
    $current->modify('-11 months');

    for ($i = 0; $i < 12; $i++) {

        $year  = (int) $current->format('Y');
        $month = (int) $current->format('m');
        $key   = $current->format('Y-m');

        $output[] = [
            'month' => $month,
            'count' => $db_data[$key] ?? 0
        ];

        $current->modify('+1 month');
    }

    return $output;
}
