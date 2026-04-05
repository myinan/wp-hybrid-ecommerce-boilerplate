<?php

namespace App\Features\Product\Search\Domain;

use App\Shared\Logger\LoggerInterface;

if (!defined('ABSPATH')) {
  exit;
}

class SearchLogRepository
{
  private LoggerInterface $logger;

  public function __construct(LoggerInterface $logger)
  {
    $this->logger = $logger;
  }

  /**
   * Get the correct table name with prefix.
   */
  private function getTableName(): string
  {
    global $wpdb;
    return $wpdb->prefix . 'relevanssi_log';
  }

  /**
   * Fetch paginated logs directly from DB.
   */
  public function getAll(int $limit, int $offset, string $orderBy = 'time', string $order = 'DESC'): array
  {
    global $wpdb;
    $tableName = $this->getTableName();

    // Check if table exists first to avoid fatal errors if Relevanssi is disabled
    if ($wpdb->get_var("SHOW TABLES LIKE '$tableName'") !== $tableName) {
      $this->logger->notice('SearchLogRepository: Relevanssi log table not found.', ['table' => $tableName]);
      return [];
    }

    // Allow themes to append allowed sorting columns if they modify the list table
    $allowedSorts = apply_filters('ecommerce_core_search_log_allowed_sorts', ['query', 'hits', 'time', 'user_id']);

    if (!in_array($orderBy, $allowedSorts)) {
      $orderBy = 'time';
    }
    $order = strtoupper($order) === 'ASC' ? 'ASC' : 'DESC';

    return $wpdb->get_results(
      $wpdb->prepare("SELECT * FROM $tableName ORDER BY $orderBy $order LIMIT %d OFFSET %d", $limit, $offset),
      ARRAY_A
    );
  }

  public function countAll(): int
  {
    global $wpdb;
    $tableName = $this->getTableName();

    if ($wpdb->get_var("SHOW TABLES LIKE '$tableName'") !== $tableName) {
      return 0;
    }

    return (int) $wpdb->get_var("SELECT COUNT(*) FROM $tableName");
  }

  /**
   * Clear logs (Optional feature)
   */
  public function clearLogs(): void
  {
    global $wpdb;
    $tableName = $this->getTableName();

    // Safety check
    if ($wpdb->get_var("SHOW TABLES LIKE '$tableName'") === $tableName) {
      $wpdb->query("TRUNCATE TABLE $tableName");
    }
  }
}
