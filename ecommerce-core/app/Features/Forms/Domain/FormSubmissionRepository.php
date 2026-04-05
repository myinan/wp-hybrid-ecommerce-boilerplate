<?php

namespace App\Features\Forms\Domain;

use App\Shared\Logger\LoggerInterface;

class FormSubmissionRepository
{
  private LoggerInterface $logger;

  public function __construct(LoggerInterface $logger)
  {
    $this->logger = $logger;
  }

  /**
   * Saves a generic form submission to the custom database table.
   * 
   * @param string $formType The type of form (e.g., 'Contact', 'Franchise').
   * @param string $name The name of the submitter.
   * @param string $message The main message body.
   * @param array $metaData Additional fields (email, phone, subject, city, etc.).
   * @return int The ID of the inserted row, or 0 on failure.
   */
  public function save(string $formType, string $name, string $message, array $metaData): int
  {
    global $wpdb;
    $tableName = FormTableMigration::getTableName();

    // Force UTF8MB4 connection to prevent Mojibake (e.g. alÄ±ndÄ±)
    $wpdb->query("SET NAMES 'utf8mb4'");

    // Extract core columns (Default to NULL if missing or empty)
    $email = !empty($metaData['email']) ? sanitize_email($metaData['email']) : null;
    $phone = !empty($metaData['phone']) ? sanitize_text_field($metaData['phone']) : null;
    $subject = !empty($metaData['subject']) ? sanitize_text_field($metaData['subject']) : null;

    // Treat empty message string as NULL
    $messageContent = !empty($message) ? wp_kses_post($message) : null;

    // Remove extracted fields from metaData array to avoid duplication
    unset($metaData['email'], $metaData['phone'], $metaData['subject']);

    // If metaData array is empty after extraction, store NULL instead of "[]"
    $metaDataValue = !empty($metaData) ? json_encode($metaData, JSON_UNESCAPED_UNICODE) : null;

    // Prepare data for insertion
    $data = [
      'form_type'  => sanitize_text_field($formType),
      'name'       => sanitize_text_field($name),
      'email'      => $email,
      'phone'      => $phone,
      'subject'    => $subject,
      'message'    => $messageContent,
      'meta_data'  => $metaDataValue,
      'created_at' => current_time('mysql'),
      'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '',
      'status'     => 'new'
    ];

    // Define format for each column
    $format = [
      '%s', // form_type
      '%s', // name
      '%s', // email
      '%s', // phone
      '%s', // subject
      '%s', // message
      '%s', // meta_data
      '%s', // created_at
      '%s', // ip_address
      '%s'  // status
    ];

    $result = $wpdb->insert($tableName, $data, $format);

    if ($result === false) {
      $this->logger->error("FormSubmissionRepository: Database Insertion Failed", [
        'error' => $wpdb->last_error,
        'formType' => $formType,
        'email' => $email
      ]);
      return 0;
    }

    return $wpdb->insert_id;
  }

  // --- READ OPERATIONS ---

  /**
   * Fetch a single submission by ID.
   * 
   * @param int $id The submission ID.
   * @return array|null The row as an associative array, or null if not found.
   */
  public function getById(int $id)
  {
    global $wpdb;
    $tableName = FormTableMigration::getTableName();

    // Ensure correct charset for reading
    $wpdb->query("SET NAMES 'utf8mb4'");

    $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM $tableName WHERE id = %d", $id), ARRAY_A);

    return $row;
  }

  /**
   * Fetch paginated items for the List Table.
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
    $tableName = FormTableMigration::getTableName();

    // Ensure correct charset for reading
    $wpdb->query("SET NAMES 'utf8mb4'");

    // Whitelist sortable columns to prevent SQL injection
    $allowedSorts = ['id', 'form_type', 'name', 'email', 'created_at', 'status'];
    if (!in_array($orderBy, $allowedSorts)) {
      $orderBy = 'created_at';
    }

    // Whitelist order direction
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
    $tableName = FormTableMigration::getTableName();
    return (int) $wpdb->get_var("SELECT COUNT(id) FROM $tableName");
  }

  /**
   * Delete a submission.
   * 
   * @param int $id The submission ID.
   * @return bool True on success.
   */
  public function delete(int $id): bool
  {
    global $wpdb;
    $tableName = FormTableMigration::getTableName();

    $result = $wpdb->delete($tableName, ['id' => $id], ['%d']);
    return $result !== false;
  }

  /**
   * Update status (e.g., mark as read).
   * 
   * @param int $id The submission ID.
   * @param string $status The new status.
   * @return bool True on success.
   */
  public function updateStatus(int $id, string $status): bool
  {
    global $wpdb;
    $tableName = FormTableMigration::getTableName();

    $result = $wpdb->update(
      $tableName,
      ['status' => sanitize_key($status)],
      ['id' => $id],
      ['%s'],
      ['%d']
    );
    return $result !== false;
  }
}
