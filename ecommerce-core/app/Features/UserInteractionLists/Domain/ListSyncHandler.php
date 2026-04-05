<?php

namespace App\Features\UserInteractionLists\Domain;

use App\Shared\Session\GuestSessionManager;
use App\Features\UserInteractionLists\Domain\ListStorageRepository;

if (!defined('ABSPATH')) {
  exit;
}

/**
 * Handles the logic for merging guest session lists (Wishlist, Compare, Saved For Later)
 * into user accounts upon login.
 */
class ListSyncHandler
{
  private ListStorageRepository $repository;
  private GuestSessionManager $guestSession;

  private const KEYS_TO_MERGE = [
    'ecommerce_wishlist',
    'ecommerce_saved_for_later',
    'ecommerce_compare_list'
  ];

  public function __construct(ListStorageRepository $repository, GuestSessionManager $guestSession)
  {
    $this->repository = $repository;
    $this->guestSession = $guestSession;
  }

  /**
   * Captures the current guest session lists.
   * Accesses the GuestSessionManager directly to grab data before login context switch.
   */
  public function captureGuestLists(): array
  {
    $data = [];
    foreach (self::KEYS_TO_MERGE as $key) {
      // Use GuestSessionManager explicitly to read cookie/transient
      $list = $this->guestSession->get($key);
      if (!empty($list) && is_array($list)) {
        $data[$key] = array_map('intval', $list);
      }
    }
    return $data;
  }

  /**
   * Merges captured list data into the user account and clears guest list data.
   */
  public function mergeListsToUser(int $userId, array $listsData): void
  {
    $this->repository->mergeDataToUser($userId, $listsData);

    // Clear ONLY the specific list data from the guest session.
    // We do NOT destroy the entire session (cookie), as it might hold 
    // other data like Additional Billing Info needed for the current checkout flow.
    foreach (self::KEYS_TO_MERGE as $key) {
      $this->guestSession->delete($key);
    }
  }
}
