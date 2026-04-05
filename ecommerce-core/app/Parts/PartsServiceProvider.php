<?php

namespace App\Parts;

use App\Core\DI\DIContainer;
use App\Parts\Head\HeadDataProvider;
use App\Parts\Header\HeaderDataProvider;
use App\Parts\Footer\FooterDataProvider;

/**
 * Registers the theme's "Part" Data Providers with the DI container.
 * These services are typically instantiated on-demand within template files.
 */
class PartsServiceProvider
{
  public function register(DIContainer $container): void
  {
    $container->register('head_data_provider', function ($c) {
      return new HeadDataProvider(
        $c->get('language_manager'),
        $c->get('data_translator'),
        $c->get('template_cache_service'),
        $c->get('schema_generator_service')
      );
    });

    $container->register('header_data_provider', function ($c) {
      return new HeaderDataProvider(
        $c->get('language_manager'),
        $c->get('data_translator'),
        $c->get('theme_cache'),
        $c->get('template_cache_service'),
        $c->get('category_tree_service')
      );
    });

    $container->register('footer_data_provider', function ($c) {
      return new FooterDataProvider(
        $c->get('language_manager'),
        $c->get('static_translator'),
        $c->get('theme_cache'),
        $c->get('data_translator')
      );
    });
  }
}
