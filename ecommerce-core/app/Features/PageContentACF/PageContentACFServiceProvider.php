<?php

namespace App\Features\PageContentACF;

use App\Core\DI\DIContainer;
use App\Features\PageContentACF\CommonFields\TranslatedPageTitle;
use App\Features\PageContentACF\FlexibleContentLayouts\AcfFieldGroupRegistrar;
use App\Features\PageContentACF\FlexibleContentLayouts\FlexibleContentLayoutsRegistry;
use App\Features\PageContentACF\FlexibleContentLayouts\PageContentLayoutManager;

/**
 * Registers all services related to the Page Content ACF feature.
 */
class PageContentACFServiceProvider
{
  public function register(DIContainer $container): void
  {
    // --- Sub-Feature: CommonFields ---
    $container->register('translated_page_title_service', function ($c) {
      return new TranslatedPageTitle(
        $c->get('language_manager')
      );
    });

    // --- Sub-Feature: FlexibleContentLayouts ---
    $container->register('acf_field_group_registrar', function ($c) {
      return new AcfFieldGroupRegistrar();
    });

    $container->register('flexible_content_layouts_registry', function ($c) {
      return new FlexibleContentLayoutsRegistry(
        $c->get('language_manager')
      );
    });

    $container->register('page_content_layout_manager', function ($c) {
      return new PageContentLayoutManager(
        $c->get('flexible_content_layouts_registry'),
        $c->get('acf_field_group_registrar'),
        $c->get('logger') // Inject Logger
      );
    });
  }
}
