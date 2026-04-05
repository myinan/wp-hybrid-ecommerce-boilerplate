<?php

namespace ClientTheme\Features;

use ClientTheme\Core\DI\DIContainer;
use ClientTheme\Features\PageContent\CustomLayoutsSubscriber;
use ClientTheme\Features\ThemeTranslations\ThemeTranslationLoader;

class FeaturesServiceProvider
{
  public function register(DIContainer $container): void
  {
    // Register Page Content Layouts
    $container->register('custom_layouts_subscriber', function ($c) {
      return new CustomLayoutsSubscriber(
        $c->get('logger'),
        $c->get('page_partials_data_provider')
      );
    });

    // Register Theme Translations Feature
    $container->register('theme_translation_loader', function ($c) {
      return new ThemeTranslationLoader();
    });
  }
}
