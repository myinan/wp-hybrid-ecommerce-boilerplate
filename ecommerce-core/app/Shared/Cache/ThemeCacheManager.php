<?php

namespace App\Shared\Cache;

use App\Shared\Lang\LanguageManager\LanguageManagerInterface;
use App\Shared\Cache\Strategies\CacheStorageStrategyInterface;
use App\Shared\Logger\LoggerInterface;

if (!defined('ABSPATH')) {
  exit;
}

/**
 * Centralized Cache Manager.
 * 
 * Implements "Versioned Keys" for robust group invalidation.
 * Instead of trying to delete thousands of dynamic keys (impossible with Transients),
 * we append a version number to the key (e.g., v1_menu_en).
 * To flush the group, we increment the version (v2), making all v1 keys instantly stale/inaccessible.
 */
class ThemeCacheManager implements CacheInterface
{
  private array $rules;
  private LanguageManagerInterface $languageManager;
  private CacheStorageStrategyInterface $storageStrategy;
  private LoggerInterface $logger;

  // In-memory cache for group versions to reduce DB hits during a single request
  private array $groupVersions = [];

  public function __construct(
    array $rules,
    LanguageManagerInterface $languageManager,
    CacheStorageStrategyInterface $storageStrategy,
    LoggerInterface $logger
  ) {
    $this->rules = $rules;
    $this->languageManager = $languageManager;
    $this->storageStrategy = $storageStrategy;
    $this->logger = $logger;

    $this->registerInvalidationHooks();
  }

  /**
   * Resolves the Storage Group name (base_key) from the rules configuration.
   */
  private function resolveGroup(?string $group): string
  {
    if ($group && isset($this->rules[$group]['base_key'])) {
      return $this->rules[$group]['base_key'];
    }
    return 'theme_default';
  }

  /**
   * Gets the current version number for a specific storage group.
   * Versions are stored in wp_options to persist across requests.
   */
  private function getGroupVersion(string $storageGroup): int
  {
    if (isset($this->groupVersions[$storageGroup])) {
      return $this->groupVersions[$storageGroup];
    }

    // Default version is 1. We use a distinct option name pattern.
    $optionName = "theme_cache_v_{$storageGroup}";

    // We use get_option directly here. It's autoloaded by WP, so it's fast.
    $version = (int) get_option($optionName, 1);

    $this->groupVersions[$storageGroup] = $version;
    return $version;
  }

  /**
   * Increments the version for a group, effectively invalidating all its keys.
   */
  private function incrementGroupVersion(string $storageGroup): void
  {
    $currentVersion = $this->getGroupVersion($storageGroup);
    $newVersion = $currentVersion + 1;

    update_option("theme_cache_v_{$storageGroup}", $newVersion);

    // Update local memory cache immediately
    $this->groupVersions[$storageGroup] = $newVersion;

    $this->logger->info("ThemeCacheManager: Incremented version for group '{$storageGroup}' to {$newVersion}");

    // Action: Fire an event so external integrations (e.g., Varnish, Cloudflare) know a group flushed
    do_action('ecommerce_core_cache_group_flushed', $storageGroup, $newVersion);
  }

  /**
   * Constructs the final versioned key.
   * Format: {version}_{original_key}
   */
  private function buildVersionedKey(string $key, string $storageGroup): string
  {
    $version = $this->getGroupVersion($storageGroup);
    return "v{$version}_{$key}";
  }

  public function get(string $key, ?string $group = null)
  {
    $storageGroup = $this->resolveGroup($group);
    $versionedKey = $this->buildVersionedKey($key, $storageGroup);

    $value = $this->storageStrategy->get($versionedKey, $storageGroup);

    // Filter: Allow intercepting the read value
    return apply_filters('ecommerce_core_cache_get', $value, $key, $group);
  }

  public function set(string $key, $value, int $expiration = 0, ?string $group = null): bool
  {
    $storageGroup = $this->resolveGroup($group);
    $versionedKey = $this->buildVersionedKey($key, $storageGroup);

    // Filter: Allow intercepting/modifying the value before it's written
    $value = apply_filters('ecommerce_core_cache_set_value', $value, $key, $group);

    return $this->storageStrategy->set($versionedKey, $value, $storageGroup, $expiration);
  }

  public function delete(string $key, ?string $group = null): bool
  {
    $storageGroup = $this->resolveGroup($group);
    $versionedKey = $this->buildVersionedKey($key, $storageGroup);

    return $this->storageStrategy->delete($versionedKey, $storageGroup);
  }

  /**
   * "Flushes" a group by incrementing its version number.
   * This is atomic and works regardless of the storage backend.
   */
  public function flushGroup(string $groupName): void
  {
    if (!isset($this->rules[$groupName])) {
      $this->logger->warning('ThemeCacheManager: Attempted to flush unknown cache group.', ['group' => $groupName]);
      return;
    }

    $storageGroup = $this->rules[$groupName]['base_key'];
    $this->incrementGroupVersion($storageGroup);
  }

  /**
   * Registers WP hooks to trigger invalidation based on rules.
   */
  private function registerInvalidationHooks(): void
  {
    foreach ($this->rules as $groupName => $config) {
      if (empty($config['invalidation_hooks'])) {
        continue;
      }

      foreach ($config['invalidation_hooks'] as $hookName => $args) {
        // Register with high priority (10) and 2 arguments to capture context
        add_action($hookName, function ($arg1 = null, $arg2 = null) use ($groupName, $args) {
          $this->handleInvalidation($groupName, $args, $arg1, $arg2);
        }, 10, 2);
      }
    }
  }

  /**
   * Logic to determine if a hook firing should actually trigger a flush.
   */
  private function handleInvalidation(string $groupName, array $args, $arg1 = null, $arg2 = null): void
  {
    // 1. Check Options Page Logic
    if (!empty($args['check_options_page'])) {
      $isOptionsSave = ($arg1 === 'options') || (is_string($arg1) && strpos($arg1, 'option') !== false);
      if ($isOptionsSave) {
        $this->flushGroup($groupName);
      }
      return;
    }

    // 2. Check Taxonomy Logic
    if (!empty($args['taxonomy'])) {
      // If the hook fires for a taxonomy we don't care about, ignore it.
      // E.g. saving a 'post_tag' shouldn't flush 'product_cat_tree'.
      if ($arg2 !== $args['taxonomy']) {
        return;
      }
    }

    // Filter: Allow themes to bypass invalidation for specific events dynamically
    if (!apply_filters('ecommerce_core_should_flush_cache_group', true, $groupName, $args, $arg1, $arg2)) {
      return;
    }

    // If logic passes, flush the group.
    $this->flushGroup($groupName);
  }
}
