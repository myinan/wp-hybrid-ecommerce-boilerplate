<?php

namespace App\Core\DI;

use Exception;

/**
 * A simple Dependency Injection (DI) container for managing class instances.
 * This class itself is a Singleton, but it allows other classes to avoid the pattern.
 */
final class DIContainer
{
  private static ?DIContainer $instance = null;
  private array $factories = [];
  private array $instances = [];

  private function __construct() {}
  private function __clone() {}

  public static function getInstance(): DIContainer
  {
    if (null === self::$instance) {
      self::$instance = new self();
    }
    return self::$instance;
  }

  /**
   * Registers the recipe for how to create a service.
   *
   * @param string   $key      The unique identifier for the service.
   * @param callable $callable A callable function that returns the service instance.
   */
  public function register(string $key, callable $callable): void
  {
    $this->factories[$key] = $callable;
  }

  /**
   * Gets a service instance from the container.
   * If the service hasn't been created yet, it will be instantiated,
   * stored, and then returned.
   *
   * @param string $key The unique identifier for the service.
   * @return mixed The service instance.
   * @throws Exception If the service cannot be found or created.
   */
  public function get(string $key)
  {
    // If we already have an instance, return it immediately.
    if (isset($this->instances[$key])) {
      return $this->instances[$key];
    }

    // If we don't have a factory for it, we can't create it.
    if (!isset($this->factories[$key])) {
      throw new Exception("Service '{$key}' not found in container.");
    }

    // Create the new instance using the factory, passing the container itself
    // so that services can depend on other services.
    $this->instances[$key] = $this->factories[$key]($this);

    return $this->instances[$key];
  }
}
