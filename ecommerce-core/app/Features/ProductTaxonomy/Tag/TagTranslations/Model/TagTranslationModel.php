<?php

namespace App\Features\ProductTaxonomy\Tag\TagTranslations\Model;

use App\Shared\Lang\LanguageManager\LanguageManagerInterface;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Handles retrieving and managing tag translation data.
 */
class TagTranslationModel
{
  private LanguageManagerInterface $languageManager;

  public function __construct(LanguageManagerInterface $languageManager)
  {
    $this->languageManager = $languageManager;
  }

  public function getTranslations(int $termId, string $lang): array
  {
    if (!function_exists('get_field') || !$termId || !$this->languageManager->isSupported($lang)) {
      return [];
    }
    $translations = [
      'name' => get_field('name_' . $lang, 'product_tag_' . $termId),
      'description' => get_field('description_' . $lang, 'product_tag_' . $termId),
    ];

    $translations = array_filter($translations, fn($value) => !empty($value));

    // Append-Only Filter: Allow clients to add translated custom fields
    return apply_filters('ecommerce_core_tag_translations_array', $translations, $termId, $lang);
  }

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
