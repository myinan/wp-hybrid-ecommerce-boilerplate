<?php

namespace App\Shared\Cache;

if (!defined('ABSPATH')) {
  exit;
}

/**
 * A generic interface for a key-value caching service.
 */
interface CacheInterface
{
  /**
   * Get a value from the cache.
   * @param string $key The unique key identifier (e.g., 'en', 'home_page').
   * @param string|null $group Optional group name (from cache-rules) to prefix the key.
   * @return mixed The cached value or false if not found.
   */
  public function get(string $key, ?string $group = null);

  /**
   * Set a value in the cache.
   * @param string $key The unique key identifier.
   * @param mixed $value The data to store.
   * @param int $expiration Time in seconds (default 0 for no expiration).
   * @param string|null $group Optional group name to prefix the key.
   * @return bool True if value was set, false otherwise.
   */
  public function set(string $key, $value, int $expiration = 0, ?string $group = null): bool;

  /**
   * Delete a specific key from the cache.
   * @param string $key The unique key identifier.
   * @param string|null $group Optional group name.
   * @return bool True if successful, false otherwise.
   */
  public function delete(string $key, ?string $group = null): bool;

  /**
   * Clears all cached items for a specific logical group.
   * Uses the group's base_key and known language variants to flush data.
   * 
   * @param string $groupName The key defined in cache-rules.php.
   */
  public function flushGroup(string $groupName): void;
}
