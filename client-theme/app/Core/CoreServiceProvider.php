<?php

namespace ClientTheme\Core;

use ClientTheme\Core\DI\DIContainer;
use ClientTheme\Core\EnqueueAssets;

class CoreServiceProvider
{
  public function register(DIContainer $container): void
  {
    $container->register('theme_enqueue_assets', function ($c) {
      return new EnqueueAssets($c->get('logger')); // Use bridged logger key
    });
  }
}
