<?php

namespace App\Features\MailingConsent\Repository;

use App\Features\MailingConsent\Domain\MailingConsentTableMigration;
use App\Shared\Logger\LoggerInterface;

if (!defined('ABSPATH')) {
  exit;
}

class MailingConsentRepository
{
  private LoggerInterface $logger;

  public function __construct(LoggerInterface $logger)
  {
    $this->logger = $logger;
  }

  /**
   * Records a mailing consent.
   */
  public function subscribe(string $email, string $source = 'unknown'): bool
  {
    global $wpdb;
    $tableName = MailingConsentTableMigration::getTableName();
    $sanitizedEmail = sanitize_email($email);

    if (!is_email($sanitizedEmail)) {
      return false;
    }

    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '';

    $source = apply_filters('ecommerce_core_mailing_consent_source', $source, $sanitizedEmail);

    // Use INSERT ... ON DUPLICATE KEY UPDATE for atomic upsert
    $sql = $wpdb->prepare(
      "INSERT INTO $tableName (email, source, status, ip_address, created_at) 
       VALUES (%s, %s, 'subscribed', %s, %s) 
       ON DUPLICATE KEY UPDATE status = 'subscribed', source = VALUES(source), ip_address = VALUES(ip_address), updated_at = %s",
      $sanitizedEmail,
      $source,
      $ipAddress,
      current_time('mysql'),
      current_time('mysql')
    );

    $result = $wpdb->query($sql);

    if ($result === false) {
      $this->logger->error('MailingConsentRepository: Database error during subscription.', [
        'email' => $sanitizedEmail,
        'error' => $wpdb->last_error
      ]);
      return false;
    }

    // Action hook for external CRM integration (Mailchimp, Klaviyo, etc.)
    do_action('ecommerce_core_mailing_consent_subscribed', $sanitizedEmail, $source, $ipAddress);

    return true;
  }

  /**
   * Revokes consent (Soft delete / Status change).
   */
  public function unsubscribe(string $email): bool
  {
    global $wpdb;
    $tableName = MailingConsentTableMigration::getTableName();
    $sanitizedEmail = sanitize_email($email);

    $result = $wpdb->update(
      $tableName,
      ['status' => 'unsubscribed'],
      ['email' => $sanitizedEmail],
      ['%s'],
      ['%s']
    );

    if ($result !== false) {
      do_action('ecommerce_core_mailing_consent_unsubscribed', $sanitizedEmail);
    }

    return $result !== false;
  }

  public function hasConsent(string $email): bool
  {
    global $wpdb;
    $tableName = MailingConsentTableMigration::getTableName();
    $sanitizedEmail = sanitize_email($email);

    $status = $wpdb->get_var($wpdb->prepare(
      "SELECT status FROM $tableName WHERE email = %s",
      $sanitizedEmail
    ));

    return $status === 'subscribed';
  }

  public function getAll(int $limit, int $offset, string $orderBy = 'created_at', string $order = 'DESC'): array
  {
    global $wpdb;
    $tableName = MailingConsentTableMigration::getTableName();

    $allowedSorts = apply_filters('ecommerce_core_mailing_consent_allowed_sorts', ['email', 'status', 'source', 'created_at']);
    if (!in_array($orderBy, $allowedSorts)) {
      $orderBy = 'created_at';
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
    $tableName = MailingConsentTableMigration::getTableName();
    return (int) $wpdb->get_var("SELECT COUNT(id) FROM $tableName");
  }

  public function delete(int $id): bool
  {
    global $wpdb;
    $tableName = MailingConsentTableMigration::getTableName();

    // Retrieve email before deletion for the hook
    $email = $wpdb->get_var($wpdb->prepare("SELECT email FROM $tableName WHERE id = %d", $id));

    $result = (bool) $wpdb->delete($tableName, ['id' => $id], ['%d']);

    if ($result && $email) {
      do_action('ecommerce_core_mailing_consent_deleted', $email, $id);
    }

    return $result;
  }
}
