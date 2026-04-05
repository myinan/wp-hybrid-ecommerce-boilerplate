<?php

namespace App\Partials;

use App\Core\DI\DIContainer;
use App\Partials\PageContent\PagePartialsDataProvider;
use App\Partials\PostContent\PostPartialsDataProvider;

/**
 * Registers services related to Flexible Content Partials.
 */
class PartialsServiceProvider
{
  public function register(DIContainer $container): void
  {
    $container->register('page_partials_data_provider', function ($c) {
      return new PagePartialsDataProvider(
        $c->get('static_translator'),
        $c->get('data_translator'),
        $c->get('template_cache_service')
      );
    });

    // Register the data provider for post/CPT partials
    $container->register('post_partials_data_provider', function ($c) {
      return new PostPartialsDataProvider(
        $c->get('data_translator'),
        $c->get('template_cache_service'),
        $c->get('static_translator')
      );
    });
  }
}
