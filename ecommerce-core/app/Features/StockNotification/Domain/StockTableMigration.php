<?php

namespace App\Features\StockNotification\Domain;

if (!defined('ABSPATH')) {
  exit;
}

class StockTableMigration
{
  private const TABLE_NAME = 'ecommerce_stock_waitlist';
  private const DB_VERSION = '1.0.1'; // BUMP VERSION to trigger update
  private const OPTION_KEY = 'ecommerce_stock_waitlist_db_version';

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
    $tableName = $this->getTableName();
    $result = $wpdb->get_var("SHOW TABLES LIKE '$tableName'");
    return $result === $tableName;
  }

  private function createTable(): void
  {
    global $wpdb;

    $tableName = $wpdb->prefix . self::TABLE_NAME;
    $charsetCollate = $wpdb->get_charset_collate();

    if (empty($charsetCollate)) {
      $charsetCollate = "DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
    }

    $sql = "CREATE TABLE $tableName (
      id bigint(20) NOT NULL AUTO_INCREMENT,
      product_id bigint(20) NOT NULL,
      variation_id bigint(20) DEFAULT 0,
      email varchar(100) NOT NULL,
      created_at datetime DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY  (id),
      KEY product_lookup (product_id, variation_id),
      UNIQUE KEY unique_subscription (product_id, variation_id, email)
    ) $charsetCollate;";

    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);

    // FIX: Force conversion to UTF8MB4 to support international emails
    $wpdb->query("ALTER TABLE $tableName CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
  }

  public static function getTableName(): string
  {
    global $wpdb;
    return $wpdb->prefix . self::TABLE_NAME;
  }
}
