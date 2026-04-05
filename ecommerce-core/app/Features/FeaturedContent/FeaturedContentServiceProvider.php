<?php

namespace App\Features\FeaturedContent;

use App\Core\DI\DIContainer;
use App\Features\FeaturedContent\Admin\FeaturedTaxonomyService;
use App\Features\FeaturedContent\Api\Controllers\FeaturedContentController;
use App\Features\FeaturedContent\Api\FeaturedContentApiRegistrar;

class FeaturedContentServiceProvider
{
  public function register(DIContainer $container): void
  {
    // Admin Service
    $container->register('featured_taxonomy_service', function ($c) {
      return new FeaturedTaxonomyService();
    });

    // API Controller
    $container->register('featured_content_controller', function ($c) {
      return new FeaturedContentController(
        $c->get('api_response_builder')
      );
    });

    // API Registrar
    $container->register('featured_content_api_registrar', function ($c) {
      return new FeaturedContentApiRegistrar(
        $c->get('featured_content_controller')
      );
    });
  }
}
