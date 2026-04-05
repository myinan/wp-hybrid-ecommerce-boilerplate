<?php

namespace App\Features\MailingConsent\Domain;

if (!defined('ABSPATH')) {
  exit;
}

class MailingConsentTableMigration
{
  private const DEFAULT_TABLE_NAME = 'ecommerce_mailing_consents';
  private const DB_VERSION = '1.0.0';
  private const OPTION_KEY = 'ecommerce_mailing_consent_db_version';

  public function checkAndCreate(): void
  {
    $installedVersion = get_option(self::OPTION_KEY);
    $forceMigration = apply_filters('ecommerce_core_force_mailing_consent_table_migration', false);

    if ($forceMigration || $installedVersion !== self::DB_VERSION || !$this->tableExists()) {
      $this->createTable();
      update_option(self::OPTION_KEY, self::DB_VERSION);
    }
  }

  private function tableExists(): bool
  {
    global $wpdb;
    $tableName = self::getTableName();
    $result = $wpdb->get_var("SHOW TABLES LIKE '$tableName'");
    return $result === $tableName;
  }

  private function createTable(): void
  {
    global $wpdb;

    $tableName = self::getTableName();
    $charsetCollate = $wpdb->get_charset_collate();

    if (empty($charsetCollate)) {
      $charsetCollate = "DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
    }

    $sql = "CREATE TABLE $tableName (
      id bigint(20) NOT NULL AUTO_INCREMENT,
      email varchar(100) NOT NULL,
      source varchar(50) DEFAULT 'unknown',
      status varchar(20) DEFAULT 'subscribed',
      ip_address varchar(100) DEFAULT '',
      created_at datetime DEFAULT CURRENT_TIMESTAMP,
      updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      PRIMARY KEY  (id),
      UNIQUE KEY unique_email (email),
      KEY status (status)
    ) $charsetCollate;";

    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);
    
    do_action('ecommerce_core_mailing_consent_table_created', $tableName);
  }

  public static function getTableName(): string
  {
    global $wpdb;
    $name = apply_filters('ecommerce_core_mailing_consent_table_name', self::DEFAULT_TABLE_NAME);
    return $wpdb->prefix . $name;
  }
}