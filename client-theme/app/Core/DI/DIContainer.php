<?php

namespace ClientTheme\Core\DI;

final class DIContainer
{
  private static ?DIContainer $instance = null;
  private array $factories = [];
  private array $instances = [];

  private function __construct() {}

  public static function getInstance(): DIContainer
  {
    if (null === self::$instance) self::$instance = new self();
    return self::$instance;
  }

  public function register(string $key, callable $callable): void
  {
    $this->factories[$key] = $callable;
  }

  public function get(string $key)
  {
    if (isset($this->instances[$key])) return $this->instances[$key];
    if (!isset($this->factories[$key])) throw new \Exception("Service '{$key}' not found.");
    $this->instances[$key] = $this->factories[$key]($this);
    return $this->instances[$key];
  }
}
