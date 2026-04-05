<?php

namespace App\Features\ProductTaxonomy\Category\CategoryTranslations\Model;

use App\Shared\Lang\LanguageManager\LanguageManagerInterface;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Handles retrieving and managing category translation data.
 * Now receives its dependencies via the DI container.
 */
class CategoryTranslationModel
{
  private LanguageManagerInterface $languageManager;

  /**
   * The constructor now accepts the LanguageManager via its interface.
   *
   * @param LanguageManagerInterface $languageManager The language management service.
   */
  public function __construct(LanguageManagerInterface $languageManager)
  {
    $this->languageManager = $languageManager;
  }

  /**
   * Get translations for a category term
   *
   * @param int $termId The term ID
   * @param string $lang The language code
   * @return array The translated fields
   */
  public function getTranslations(int $termId, string $lang): array
  {
    if (!function_exists('get_field') || !$termId || !$this->languageManager->isSupported($lang)) {
      return [];
    }

    $translations = [
      'name' => get_field('name_' . $lang, 'product_cat_' . $termId),
      'description' => get_field('description_' . $lang, 'product_cat_' . $termId),
    ];

    return array_filter($translations, fn($value) => !empty($value));
  }

  /**
   * Get all supported translations for a category
   *
   * @param int $termId The term ID
   * @return array All translations keyed by language code
   */
  public function getAllTranslations(int $termId): array
  {
    $translationLanguages = $this->languageManager->getTranslationLanguageCodes();
    $allTranslations = [];

    foreach ($translationLanguages as $lang) {
      $langTranslations = $this->getTranslations($termId, $lang);
      if (!empty($langTranslations)) {
        $allTranslations[$lang] = $langTranslations;
      }
    }

    return $allTranslations;
  }
}
