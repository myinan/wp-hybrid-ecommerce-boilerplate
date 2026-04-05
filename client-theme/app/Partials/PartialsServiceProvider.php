<?php

namespace ClientTheme\Partials;

use ClientTheme\Core\DI\DIContainer;
use ClientTheme\Partials\PageContent\PagePartialsDataProvider;

class PartialsServiceProvider
{
  public function register(DIContainer $container): void
  {
    $container->register('page_partials_data_provider', function ($c) {
      // Inject the data_translator from the DI container
      return new PagePartialsDataProvider(
        $c->get('data_translator')
      );
    });
  }
}
