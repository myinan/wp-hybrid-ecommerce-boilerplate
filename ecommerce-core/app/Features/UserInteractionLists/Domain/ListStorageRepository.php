<?php

namespace App\Features\UserInteractionLists\Domain;

use App\Shared\Session\GuestSessionManager;
use App\Shared\Logger\LoggerInterface;

if (!defined('ABSPATH')) {
  exit;
}

/**
 * Repository for accessing and persisting user interaction lists (Wishlist, Compare, Saved for Later).
 * Handles the abstraction between Guest Session storage and User Meta storage.
 */
class ListStorageRepository
{
  private GuestSessionManager $guestSession;
  private LoggerInterface $logger;

  public function __construct(GuestSessionManager $guestSession, LoggerInterface $logger)
  {
    $this->guestSession = $guestSession;
    $this->logger = $logger;
  }

  /**
   * Get list items (IDs) from storage.
   */
  public function getItems(string $storageKey): array
  {
    // 1. Logged In: User Meta
    if (is_user_logged_in()) {
      $list = get_user_meta(get_current_user_id(), $storageKey, true);
      return is_array($list) ? array_map('intval', $list) : [];
    }

    // 2. Guest: Custom Session
    $list = $this->guestSession->get($storageKey);
    return is_array($list) ? array_map('intval', $list) : [];
  }

  /**
   * Update the list in storage with a new array of IDs.
   */
  public function saveItems(string $storageKey, array $ids): bool
  {
    // Sanitize: unique integers only, reset keys
    $ids = array_values(array_unique(array_map('intval', $ids)));

    // 1. Logged In: User Meta
    if (is_user_logged_in()) {
      $result = update_user_meta(get_current_user_id(), $storageKey, $ids);
      if ($result === false) {
        // Note: update_user_meta returns false if value is same as previous, 
        // so this might log false positives if not handled carefully.
        // However, for debugging actual DB errors, it can be useful.
        // We'll log it as 'debug' to avoid noise on identical updates.
        $this->logger->debug('ListStorageRepository: User meta update returned false (Value unchanged or DB error).', [
          'key' => $storageKey,
          'user_id' => get_current_user_id()
        ]);
      }
      return (bool) $result;
    }

    // 2. Guest: Custom Session
    $this->guestSession->set($storageKey, $ids);
    return true;
  }

  /**
   * Add a single item ID to a list.
   */
  public function addItem(string $storageKey, int $id): array
  {
    $current = $this->getItems($storageKey);
    if (!in_array($id, $current)) {
      $current[] = $id;
      $this->saveItems($storageKey, $current);
    }
    return $current;
  }

  /**
   * Remove a single item ID from a list.
   */
  public function removeItem(string $storageKey, int $id): array
  {
    $current = $this->getItems($storageKey);
    $updated = array_values(array_diff($current, [$id]));
    $this->saveItems($storageKey, $updated);
    return $updated;
  }

  /**
   * Toggle an item ID in a list.
   */
  public function toggleItem(string $storageKey, int $id): array
  {
    $current = $this->getItems($storageKey);
    if (in_array($id, $current)) {
      $updated = array_values(array_diff($current, [$id]));
    } else {
      $updated = $current;
      $updated[] = $id;
    }
    $this->saveItems($storageKey, $updated);
    return $updated;
  }

  /**
   * Merges an array of data into the user account meta (for login sync).
   */
  public function mergeDataToUser(int $userId, array $dataToMerge): void
  {
    foreach ($dataToMerge as $key => $items) {
      if (!empty($items) && is_array($items)) {
        $userList = get_user_meta($userId, $key, true);
        if (!is_array($userList)) $userList = [];

        // Merge and unique
        $merged = array_values(array_unique(array_merge($userList, $items)));

        update_user_meta($userId, $key, $merged);
      }
    }
  }
}
