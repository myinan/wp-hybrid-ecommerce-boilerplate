<?php

namespace ClientTheme\Core;

use ClientTheme\Core\DI\DIContainer;
use ClientTheme\Core\DI\ServiceProvider;

add_action('after_setup_theme', function () {
  if (!class_exists('ClientTheme\Core\DI\DIContainer')) return;

  $container = DIContainer::getInstance();
  (new ServiceProvider())->register($container);

  try {
    // 1. Enqueue Assets
    $container->get('theme_enqueue_assets');

    // 2. Boot Features
    $container->get('custom_layouts_subscriber');
    $container->get('theme_translation_loader');
  } catch (\Exception $e) {
    error_log('[Client Theme] Service init failed: ' . $e->getMessage());
  }
}, 20);
