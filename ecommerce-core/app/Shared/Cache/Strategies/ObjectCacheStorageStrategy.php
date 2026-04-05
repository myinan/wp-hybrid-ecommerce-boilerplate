<?php

namespace App\Shared\Cache\Strategies;

class ObjectCacheStorageStrategy implements CacheStorageStrategyInterface
{
  public function get(string $key, string $group)
  {
    // The key here already includes "v1_" from the Manager.
    return wp_cache_get($key, $group);
  }

  public function set(string $key, $value, string $group, int $expiration): bool
  {
    return wp_cache_set($key, $value, $group, $expiration);
  }

  public function delete(string $key, string $group): bool
  {
    return wp_cache_delete($key, $group);
  }
}
