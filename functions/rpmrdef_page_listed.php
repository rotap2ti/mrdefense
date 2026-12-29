<?php 
// functions/rpmrdef_page_listed.php 
if (!defined('ABSPATH')) { exit; }

function rpmrdef_page_listed($page, $listed) {

    global $wpdb;

    if (!rpmrdef_is_valid_link($page)) { return false; }

    $table = $wpdb->prefix . 'rpmrdef_links';
    $rows = $wpdb->get_results( $wpdb->prepare( "SELECT link FROM {$table} WHERE link = %s and list = %s",$page ,$listed) );

    if (empty($rows)) { return false; }
    
    return true;
}