<?php

namespace App\Core\DI;

/**
 * The main ServiceProvider for the application.
 * It orchestrates the registration of all other service providers in a specific order.
 */
class ServiceProvider
{
  /**
   * The array of service provider classes.
   *
   * These providers are registered in order. Providers registered earlier
   * can have their services be dependencies for providers registered later.
   *
   * @var array
   */
  protected array $providers = [
    // Shared services are foundational and should be registered first.
    \App\Shared\SharedServiceProvider::class,

    // Core services are registered next, as they may depend on shared services.
    \App\Core\CoreServiceProvider::class,

    // Parts (Data Providers for templates) are registered after Core.
    \App\Parts\PartsServiceProvider::class,

    \App\Partials\PartialsServiceProvider::class,

    // The FeaturesServiceProvider is registered last. It acts as a master provider
    // for all theme-specific features, either by registering them directly or
    // by delegating to sub-providers (like ProductServiceProvider).
    \App\Features\FeaturesServiceProvider::class,
  ];

  /**
   * Iterates through the providers and calls their register methods.
   *
   * @param DIContainer $container The DI container instance.
   */
  public function register(DIContainer $container): void
  {
    foreach ($this->providers as $providerClass) {
      if (class_exists($providerClass)) {
        $providerInstance = new $providerClass();
        $providerInstance->register($container);
      }
    }
  }
}
