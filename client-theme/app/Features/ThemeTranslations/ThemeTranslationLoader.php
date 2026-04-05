<?php

namespace ClientTheme\Features\ThemeTranslations;

if (!defined('ABSPATH')) exit;

class ThemeTranslationLoader
{
  public function __construct()
  {
    // Hook into the core translator right after it reads its own JSON files
    add_filter('ecommerce_core_loaded_translations', [$this, 'mergeThemeTranslations'], 10, 2);
  }

  /**
   * Merges the theme's JSON translations into the core translations.
   */
  public function mergeThemeTranslations(array $coreTranslations, string $langCode): array
  {
    // Point to the locales folder inside this specific feature directory
    $themeTranslationFile = __DIR__ . '/locales/' . $langCode . '.json';

    if (file_exists($themeTranslationFile)) {
      $themeJson = file_get_contents($themeTranslationFile);
      $themeTranslations = json_decode($themeJson, true);

      if (json_last_error() === JSON_ERROR_NONE && is_array($themeTranslations)) {
        // array_replace_recursive ensures theme keys override core keys
        return array_replace_recursive($coreTranslations, $themeTranslations);
      }
    }

    return $coreTranslations;
  }
}
