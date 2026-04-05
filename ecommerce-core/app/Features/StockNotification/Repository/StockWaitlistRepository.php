<?php

namespace App\Features\StockNotification\Repository;

use App\Features\StockNotification\Domain\StockTableMigration;
use App\Shared\Logger\LoggerInterface;

if (!defined('ABSPATH')) {
  exit;
}

/**
 * Handles database operations for the Stock Waitlist table.
 */
class StockWaitlistRepository
{
  private LoggerInterface $logger;

  public function __construct(LoggerInterface $logger)
  {
    $this->logger = $logger;
  }

  /**
   * Adds a user to the waitlist for a specific product/variation.
   * Uses INSERT IGNORE to prevent duplicate entries for the same email+product combo.
   *
   * @param string $email
   * @param int $productId
   * @param int $variationId (Optional, defaults to 0 for simple products)
   * @return bool True if inserted or already exists, false on error.
   */
  public function add(string $email, int $productId, int $variationId = 0): bool
  {
    global $wpdb;
    $tableName = StockTableMigration::getTableName();

    // Prepare data
    $data = [
      'product_id'   => $productId,
      'variation_id' => $variationId,
      'email'        => sanitize_email($email),
      'created_at'   => current_time('mysql'),
    ];

    // We use $wpdb->query with INSERT IGNORE to handle the UNIQUE constraint gracefully.
    // wpdb->insert does not support IGNORE directly.
    $sql = $wpdb->prepare(
      "INSERT IGNORE INTO $tableName (product_id, variation_id, email, created_at) VALUES (%d, %d, %s, %s)",
      $productId,
      $variationId,
      $data['email'],
      $data['created_at']
    );

    $result = $wpdb->query($sql);

    if ($result === false) {
      $this->logger->error('StockWaitlistRepository: Failed to insert record.', [
        'email' => $email,
        'product_id' => $productId,
        'db_error' => $wpdb->last_error
      ]);
      return false;
    }

    return true;
  }

  /**
   * Retrieves all subscribed emails for a specific product/variation.
   *
   * @param int $productId
   * @param int $variationId
   * @return array Array of row objects (containing email, created_at, etc.)
   */
  public function getByProduct(int $productId, int $variationId = 0): array
  {
    global $wpdb;
    $tableName = StockTableMigration::getTableName();

    return $wpdb->get_results(
      $wpdb->prepare(
        "SELECT * FROM $tableName WHERE product_id = %d AND variation_id = %d",
        $productId,
        $variationId
      ),
      ARRAY_A
    );
  }

  /**
   * Removes a specific email subscription.
   *
   * @param string $email
   * @param int $productId
   * @param int $variationId
   * @return bool
   */
  public function remove(string $email, int $productId, int $variationId = 0): bool
  {
    global $wpdb;
    $tableName = StockTableMigration::getTableName();

    $result = $wpdb->delete(
      $tableName,
      [
        'product_id' => $productId,
        'variation_id' => $variationId,
        'email' => $email
      ],
      ['%d', '%d', '%s']
    );

    return $result !== false;
  }

  /**
   * Deletes all subscriptions for a specific product/variation.
   * Used after notifications have been successfully sent.
   *
   * @param int $productId
   * @param int $variationId
   * @return int|bool Number of rows affected or false on error.
   */
  public function deleteByProduct(int $productId, int $variationId = 0)
  {
    global $wpdb;
    $tableName = StockTableMigration::getTableName();

    return $wpdb->delete(
      $tableName,
      [
        'product_id' => $productId,
        'variation_id' => $variationId
      ],
      ['%d', '%d']
    );
  }

  /**
   * Fetch paginated items for the Admin List Table.
   *
   * @param int $limit items per page.
   * @param int $offset pagination offset.
   * @param string $orderBy column to sort by.
   * @param string $order ASC or DESC.
   * @return array Array of rows.
   */
  public function getAll(int $limit, int $offset, string $orderBy = 'created_at', string $order = 'DESC'): array
  {
    global $wpdb;
    $tableName = StockTableMigration::getTableName();

    // Whitelist sortable columns to prevent SQL injection
    $allowedSorts = ['id', 'email', 'product_id', 'created_at'];
    if (!in_array($orderBy, $allowedSorts)) {
      $orderBy = 'created_at';
    }

    $order = strtoupper($order) === 'ASC' ? 'ASC' : 'DESC';

    return $wpdb->get_results(
      $wpdb->prepare("SELECT * FROM $tableName ORDER BY $orderBy $order LIMIT %d OFFSET %d", $limit, $offset),
      ARRAY_A
    );
  }

  /**
   * Count total items for pagination.
   *
   * @return int Total count.
   */
  public function countAll(): int
  {
    global $wpdb;
    $tableName = StockTableMigration::getTableName();
    return (int) $wpdb->get_var("SELECT COUNT(id) FROM $tableName");
  }

  /**
   * Delete a single subscription by ID (Admin Action).
   *
   * @param int $id The row ID.
   * @return bool
   */
  public function deleteById(int $id): bool
  {
    global $wpdb;
    $tableName = StockTableMigration::getTableName();
    $result = $wpdb->delete($tableName, ['id' => $id], ['%d']);
    return $result !== false;
  }
}
