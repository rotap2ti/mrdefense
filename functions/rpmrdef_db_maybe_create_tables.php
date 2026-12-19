<?php 
// functions/rpmrdef_db_maybe_create_tables.php
if (!defined('ABSPATH')) { exit; }


function rpmrdef_db_maybe_create_tables() {
    global $wpdb;
    $charset_collate = $wpdb->get_charset_collate();
    
    $batc_table = $wpdb->prefix . RPMRDEF_TABLE_BATCHLOG;
    $ip_control = $wpdb->prefix . RPMRDEF_TABLE_IPCONTROL;
    $logs_table = $wpdb->prefix . RPMRDEF_TABLE_LOGS;
    $logr_table = $wpdb->prefix . RPMRDEF_TABLE_LOGR;
    $bfrc_table = $wpdb->prefix . RPMRDEF_TABLE_BFORCE;
    $xmlr_table = $wpdb->prefix . RPMRDEF_CAP_XMLRPC;
    $table_link = $wpdb->prefix . 'rpmrdef_links';

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';

    $sql_links = "CREATE TABLE {$table_link} (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        link VARCHAR(255) NOT NULL,
        list ENUM('white','black') NOT NULL DEFAULT 'black',
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY list (list),
        UNIQUE KEY link_list (link, list)
    ) {$charset_collate};";
    dbDelta($sql_links);

    $sql_ipct = "CREATE TABLE {$ip_control} (
  `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ip` VARCHAR(100) NOT NULL,
  `isblock` ENUM('não','sim') NOT NULL DEFAULT 'não',
  `range` ENUM('0','1') NOT NULL DEFAULT '0',
  `reputation` INT(11) DEFAULT NULL,
  `data` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `list` ENUM('white','black') NOT NULL,
  `cd` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Count Deny',

  PRIMARY KEY  (id),
  UNIQUE KEY uniq_ip (ip),
  KEY idx_ip (ip),
  KEY idx_list (list)
    ) {$charset_collate}";
    dbDelta($sql_ipct);

    $geo_cache = $wpdb->prefix . 'rpmrdef_ip_geo_cache';
    $sql_geo_cache = "CREATE TABLE {$geo_cache} (
        ip VARCHAR(45) NOT NULL,
        country_code2 VARCHAR(2) NOT NULL DEFAULT '',
        isp VARCHAR(128) NOT NULL DEFAULT '',
        updated_at DATETIME NOT NULL,
        PRIMARY KEY (ip),
        KEY country_code2 (country_code2)
    ) {$charset_collate};";
    dbDelta($sql_geo_cache);
    
    $sql_logr = "CREATE TABLE {$logr_table} (
  `i` INT(5) NOT NULL AUTO_INCREMENT,
  `ipv4` VARCHAR(32) NOT NULL,
  `ipv6` VARCHAR(40) DEFAULT NULL,
  `data` VARCHAR(32) NOT NULL,
  `pais` VARCHAR(2) NOT NULL,
  `isp` VARCHAR(64) NOT NULL,
  `r_uri` VARCHAR(512) DEFAULT NULL,
  `browser` VARCHAR(1024) NOT NULL,
  `heuristic` VARCHAR(255) DEFAULT NULL,
  `obs` TEXT DEFAULT NULL,

  PRIMARY KEY (`i`)
    ) {$charset_collate}";
    dbDelta($sql_logr);
    
    $sql_logs = "CREATE TABLE {$logs_table} (
  `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ip` VARCHAR(45) NOT NULL,
  `data` DATETIME NOT NULL,
  `url` TEXT NOT NULL,
  `user_agent` TEXT DEFAULT NULL,
  `reason` VARCHAR(128) NOT NULL,

  PRIMARY KEY (`id`),
  KEY `idx_ip` (`ip`),
  KEY `idx_date` (`data`),
  KEY `idx_reason` (`reason`)
    ) {$charset_collate}";
    dbDelta($sql_logs);

    $sql_bfrc = "CREATE TABLE {$bfrc_table} (
  `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ip` VARCHAR(45) NOT NULL DEFAULT '0.0.0.0',
  `data` DATETIME NOT NULL,
  `url` TEXT NOT NULL,
  `pais` VARCHAR(2) DEFAULT NULL,
  `isp` VARCHAR(64) DEFAULT NULL,
  `log` TEXT NOT NULL,
  `pwd` TEXT NOT NULL,
  `reason` TEXT DEFAULT NULL,

  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_data` (`data`),
  KEY `idx_ip` (`ip`),
  KEY `idx_date` (`data`),
  KEY `idx_reason` (`reason`(768))
    ) {$charset_collate}";
    dbDelta($sql_bfrc);
    $unique_data_index = $wpdb->get_var($wpdb->prepare(
        "SHOW INDEX FROM {$bfrc_table} WHERE Key_name = %s AND Non_unique = 0",
        'uniq_data'
    ));
    if ($unique_data_index) {
        $wpdb->query("ALTER TABLE {$bfrc_table} DROP INDEX uniq_data");
    }

    $sql_xmlr = "CREATE TABLE {$xmlr_table} (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        ip VARCHAR(45) NOT NULL DEFAULT '',
        method VARCHAR(10) NOT NULL DEFAULT '',
        uri TEXT NOT NULL,
        user_agent TEXT NULL,
        referer TEXT NULL,
        content_type VARCHAR(255) NOT NULL DEFAULT '',
        content_length BIGINT UNSIGNED NOT NULL DEFAULT 0,
        request_headers LONGTEXT NULL,
        post_data LONGTEXT NULL,
        created_at DATETIME NOT NULL,
        PRIMARY KEY (id),
        KEY ip (ip),
        KEY created_at (created_at)
    ) {$charset_collate}";    
    dbDelta($sql_xmlr);

    $sql_batc = "CREATE TABLE {$batc_table} (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        ip VARCHAR(45) NOT NULL,
        method VARCHAR(10) NOT NULL,
        uri VARCHAR(500) NOT NULL,
        user_agent VARCHAR(500) NOT NULL,
        referer VARCHAR(500) NOT NULL,
        content_type VARCHAR(100) NOT NULL,
        content_length BIGINT UNSIGNED NOT NULL DEFAULT 0,
        request_headers LONGTEXT NULL,
        post_data LONGTEXT NULL,
        body_raw TINYINT(1) NOT NULL DEFAULT 0,
        body_truncated TINYINT(1) NOT NULL DEFAULT 0,
        created_at DATETIME NOT NULL,
        PRIMARY KEY (id),
        KEY ip (ip),
        KEY created_at (created_at)
    ) {$charset_collate};";
    dbDelta($sql_batc);
}



/*
function rpmrdef_db_maybe_create_tables() {
    global $wpdb;
    $charset_collate = $wpdb->get_charset_collate();
    $ip_control = $wpdb->prefix . RPMRDEF_TABLE_IPCONTROL;
    $logs_table = $wpdb->prefix . RPMRDEF_TABLE_LOGS;
    $logr_table = $wpdb->prefix . RPMRDEF_TABLE_LOGR;
    $bfrc_table = $wpdb->prefix . RPMRDEF_TABLE_BFORCE;
    $table_link = $wpdb->prefix . 'rpmrdef_links';

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    
    $sql_links = "CREATE TABLE {$table_link} (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        link VARCHAR(255) NOT NULL,
        list ENUM('white','black') NOT NULL DEFAULT 'black',
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY list (list),
        UNIQUE KEY link_list (link, list)
    ) {$charset};";

    dbDelta($sql_links);    
    
    $sql_ipct = "CREATE TABLE {$ip_control} (
  `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ip` VARCHAR(31) NOT NULL,
  `isblock` ENUM('não','sim') NOT NULL DEFAULT 'não',
  `range` ENUM('0','1') NOT NULL DEFAULT '0',
  `reputation` INT(11) DEFAULT NULL,
  `data` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `list` ENUM('white','black') NOT NULL,
  `cd` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Count Deny',

  PRIMARY KEY  (id),
  UNIQUE KEY uniq_ip (ip),
  KEY idx_ip (ip),
  KEY idx_list (list)
    ) {$charset_collate}";
    dbDelta($sql_ipct);
    
    $sql_logr = "CREATE TABLE {$logr_table} (
  `i` INT(5) NOT NULL AUTO_INCREMENT,
  `ipv4` VARCHAR(32) NOT NULL,
  `ipv6` VARCHAR(40) DEFAULT NULL,
  `data` VARCHAR(32) NOT NULL,
  `pais` VARCHAR(2) NOT NULL,
  `isp` VARCHAR(64) NOT NULL,
  `r_uri` VARCHAR(512) DEFAULT NULL,
  `browser` VARCHAR(1024) NOT NULL,
  `heuristic` VARCHAR(255) DEFAULT NULL,
  `obs` TEXT DEFAULT NULL,

  PRIMARY KEY (`i`)
    ) {$charset_collate}";
    
    dbDelta($sql_logr);
    
    $sql_logs = "CREATE TABLE {$logs_table} (
  `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ip` VARCHAR(45) NOT NULL,
  `data` DATETIME NOT NULL,
  `url` TEXT NOT NULL,
  `user_agent` TEXT DEFAULT NULL,
  `reason` VARCHAR(128) NOT NULL,

  PRIMARY KEY (`id`),
  KEY `idx_ip` (`ip`),
  KEY `idx_date` (`data`),
  KEY `idx_reason` (`reason`)
    ) {$charset_collate}";
    dbDelta($sql_logs);

    $sql_bfrc = "CREATE TABLE {$bfrc_table} (
  `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ip` VARCHAR(45) NOT NULL DEFAULT '0.0.0.0',
  `data` DATETIME NOT NULL,
  `url` TEXT NOT NULL,
  `pais` VARCHAR(2) DEFAULT NULL,
  `isp` VARCHAR(64) DEFAULT NULL,
  `log` TEXT NOT NULL,
  `pwd` TEXT NOT NULL,
  `reason` TEXT DEFAULT NULL,

  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_data` (`data`),
  KEY `idx_ip` (`ip`),
  KEY `idx_date` (`data`),
  KEY `idx_reason` (`reason`(768))
    ) {$charset_collate}";
    dbDelta($sql_bfrc);
}
*/
