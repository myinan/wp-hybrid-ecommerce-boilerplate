<?php

namespace App\Shared\Cache\Strategies;

interface CacheStorageStrategyInterface
{
  /**
   * Retrieve a value from the cache.
   *
   * @param string $key The specific key (already versioned/prefixed by Manager).
   * @param string $group The group name (useful for Object Cache backends).
   * @return mixed The cached value or false.
   */
  public function get(string $key, string $group);

  /**
   * Set a value in the cache.
   *
   * @param string $key The specific key (already versioned/prefixed).
   * @param mixed $value The value to store.
   * @param string $group The group name.
   * @param int $expiration Expiration in seconds.
   * @return bool True on success.
   */
  public function set(string $key, $value, string $group, int $expiration): bool;

  /**
   * Delete a specific key.
   *
   * @param string $key The specific key.
   * @param string $group The group name.
   * @return bool True on success.
   */
  public function delete(string $key, string $group): bool;
}
