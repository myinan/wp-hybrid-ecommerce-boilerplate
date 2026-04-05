<?php

namespace ClientTheme\Core\DI;

use App\Core\DI\DIContainer as PluginContainer;

class PluginBridgeServiceProvider
{
  public function register(DIContainer $themeContainer): void
  {
    if (!class_exists('\App\Core\DI\DIContainer')) return;

    $pluginContainer = PluginContainer::getInstance();

    $themeContainer->register('logger', function () use ($pluginContainer) {
      return $pluginContainer->get('logger');
    });

    $themeContainer->register('language_manager', function () use ($pluginContainer) {
      return $pluginContainer->get('language_manager');
    });

    $themeContainer->register('static_translator', function () use ($pluginContainer) {
      return $pluginContainer->get('static_translator');
    });

    $themeContainer->register('data_translator', function () use ($pluginContainer) {
      return $pluginContainer->get('data_translator');
    });
  }
}
