<?php 
// functions/mrdef_page_listed.php 
if (!defined('ABSPATH')) { exit; }

function mrdef_page_listed($page, $listed) {

    global $wpdb;

    if (!mrdef_is_valid_link($page)) { return false; }

    $table = $wpdb->prefix . 'mrdef_links';
    $rows = $wpdb->get_results( $wpdb->prepare( "SELECT link FROM {$table} WHERE link = %s and list = %s",$page ,$listed) );

    if (empty($rows)) { return false; }
    
    return true;
}