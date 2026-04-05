<?php

namespace ClientTheme\Core\DI;

class ServiceProvider
{
  protected array $providers = [
    \ClientTheme\Core\DI\PluginBridgeServiceProvider::class, // Load the bridge first!
    \ClientTheme\Core\CoreServiceProvider::class,
    \ClientTheme\Partials\PartialsServiceProvider::class,
    \ClientTheme\Features\FeaturesServiceProvider::class,
  ];

  public function register(DIContainer $container): void
  {
    foreach ($this->providers as $providerClass) {
      if (class_exists($providerClass)) {
        (new $providerClass())->register($container);
      }
    }
  }
}
