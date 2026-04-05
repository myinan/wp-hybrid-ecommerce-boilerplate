<?php

namespace App\Features\Navigation;

use App\Core\DI\DIContainer;
use App\Features\Navigation\MenuItemSettingsService;

class NavigationServiceProvider
{
  public function register(DIContainer $container): void
  {
    // Register the Menu Item Settings service (formerly Translations)
    // This service needs LanguageManager to define the ACF schema for multiple languages
    $container->register('menu_item_settings_service', function ($c) {
      return new MenuItemSettingsService($c->get('language_manager'));
    });
  }
}
