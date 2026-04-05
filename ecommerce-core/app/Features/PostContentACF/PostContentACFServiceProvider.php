<?php

namespace App\Features\PostContentACF;

use App\Core\DI\DIContainer;
use App\Features\PostContentACF\CommonFields\PostBanner;
use App\Features\PostContentACF\CommonFields\TranslatedPostExcerpt;
use App\Features\PostContentACF\CommonFields\TranslatedPostTitle;
use App\Features\PostContentACF\FlexibleContentLayouts\AcfFieldGroupRegistrar;
use App\Features\PostContentACF\FlexibleContentLayouts\FlexibleContentLayoutsRegistry;
use App\Features\PostContentACF\FlexibleContentLayouts\PostContentLayoutManager;

/**
 * Registers all services related to the Post Content ACF feature.
 */
class PostContentACFServiceProvider
{
  public function register(DIContainer $container): void
  {
    // Common Fields for Posts/CPTs
    $container->register('translated_post_title_service', function ($c) {
      return new TranslatedPostTitle(
        $c->get('language_manager')
      );
    });

    $container->register('translated_post_excerpt_service', function ($c) {
      return new TranslatedPostExcerpt(
        $c->get('language_manager')
      );
    });

    $container->register('post_banner_service', function ($c) {
      return new PostBanner();
    });

    // Flexible Content for Posts/CPTs
    $container->register('post_content_acf_field_group_registrar', function ($c) {
      return new AcfFieldGroupRegistrar();
    });

    $container->register('post_content_layouts_registry', function ($c) {
      return new FlexibleContentLayoutsRegistry(
        $c->get('language_manager')
      );
    });

    $container->register('post_content_layout_manager', function ($c) {
      return new PostContentLayoutManager(
        $c->get('post_content_layouts_registry'),
        $c->get('post_content_acf_field_group_registrar'),
        $c->get('logger') // Inject Logger
      );
    });
  }
}
