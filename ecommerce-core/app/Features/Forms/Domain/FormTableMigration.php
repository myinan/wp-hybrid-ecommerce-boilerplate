<?php

namespace App\Features\Forms\Domain;

if (!defined('ABSPATH')) {
  exit;
}

class FormTableMigration
{
  private const TABLE_NAME = 'ecommerce_form_submissions';
  private const DB_VERSION = '1.0.7';
  private const OPTION_KEY = 'ecommerce_form_db_version';

  public function checkAndCreate(): void
  {
    $installedVersion = get_option(self::OPTION_KEY);

    if ($installedVersion !== self::DB_VERSION || !$this->tableExists()) {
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
      form_type varchar(50) NOT NULL,
      name varchar(255) NOT NULL,
      email varchar(100) NOT NULL,
      phone varchar(50) DEFAULT NULL,
      subject varchar(255) DEFAULT NULL,
      message text DEFAULT NULL,
      meta_data longtext DEFAULT NULL,
      status varchar(20) DEFAULT 'new',
      created_at datetime NOT NULL,
      ip_address varchar(100) DEFAULT '',
      PRIMARY KEY  (id),
      KEY form_type (form_type),
      KEY email (email),
      KEY status (status)
    ) $charsetCollate;";

    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);

    // Explicit adjustments and encoding fix
    $wpdb->query("ALTER TABLE $tableName MODIFY phone varchar(50) DEFAULT NULL");
    $wpdb->query("ALTER TABLE $tableName MODIFY subject varchar(255) DEFAULT NULL");
    $wpdb->query("ALTER TABLE $tableName MODIFY message text DEFAULT NULL");
    $wpdb->query("ALTER TABLE $tableName CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
  }

  public static function getTableName(): string
  {
    global $wpdb;
    return $wpdb->prefix . self::TABLE_NAME;
  }
}
