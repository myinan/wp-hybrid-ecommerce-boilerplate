<?php

namespace App\Shared\Api\WCStoreApi;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Registry for Store API extensions.
 *
 * Manages all Store API extenders in a central location. This class is
 * instantiated as a shared service (singleton scope) by the DI container.
 */
class StoreApiRegistry
{
  /**
   * Registered extenders.
   *
   * @var array
   */
  private array $extenders = [];

  /**
   * Public constructor. Registers the hook to initialize all extenders.
   */
  public function __construct()
  {
    // The hook is now added in the constructor, so it's active as soon as
    // the service is created by the container.
    add_action('init', [$this, 'initializeExtenders'], 20);
  }

  /**
   * Register an extender.
   *
   * @param string $key Unique key for this extender.
   * @param StoreApiExtenderBase $extender The extender instance.
   * @return void
   */
  public function register(string $key, StoreApiExtenderBase $extender): void
  {
    $this->extenders[$key] = $extender;
  }

  /**
   * Get a registered extender.
   *
   * @param string $key The extender key.
   * @return StoreApiExtenderBase|null
   */
  public function get(string $key): ?StoreApiExtenderBase
  {
    return $this->extenders[$key] ?? null;
  }

  /**
   * Get all registered extenders.
   *
   * @return array
   */
  public function getAll(): array
  {
    return $this->extenders;
  }

  /**
   * Initialize all registered extenders.
   *
   * @return void
   */
  public function initializeExtenders(): void
  {
    // Filter: Allow themes to deregister or override extenders globally before initialization
    $this->extenders = apply_filters('ecommerce_core_store_api_extenders', $this->extenders);

    foreach ($this->extenders as $extender) {
      $extender->init();
    }

    // Action: Fire an event when all extenders have been successfully initialized
    do_action('ecommerce_core_store_api_extenders_initialized', $this->extenders);
  }
}
