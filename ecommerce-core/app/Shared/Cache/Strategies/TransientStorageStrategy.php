<?php

namespace App\Shared\Cache\Strategies;

class TransientStorageStrategy implements CacheStorageStrategyInterface
{
  /**
   * Constructs the final transient name.
   * Format: {group}_{key}
   * 
   * Note: The 'key' passed here will already contain the version prefix (v1_) from the Manager.
   * Result: theme_nav_menu_v1_primary_menu_en
   */
  private function buildTransientName(string $key, string $group): string
  {
    // WP Transients have a max length of 172 chars. 
    // We md5 the key if it gets too long, but usually readable keys are better for debugging.
    $combined = "{$group}_{$key}";

    if (strlen($combined) > 170) {
      return "{$group}_" . md5($key);
    }

    return $combined;
  }

  public function get(string $key, string $group)
  {
    return get_transient($this->buildTransientName($key, $group));
  }

  public function set(string $key, $value, string $group, int $expiration): bool
  {
    return set_transient($this->buildTransientName($key, $group), $value, $expiration);
  }

  public function delete(string $key, string $group): bool
  {
    return delete_transient($this->buildTransientName($key, $group));
  }
}
