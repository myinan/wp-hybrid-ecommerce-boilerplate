<?php

namespace App\Features\ProductTaxonomy\Attribute\AttributeTranslations\Model;

use App\Shared\Lang\LanguageManager\LanguageManagerInterface;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Model for handling product attribute translations.
 * Now receives its dependencies via the DI container.
 */
class AttributeTranslationsModel
{
  const ATTRIBUTE_TRANSLATION_PREFIX = 'wc_attribute_translation_';
  const TERM_META_KEY = 'attribute_term_translations';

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

  public function getSupportedLanguages(): array
  {
    return $this->languageManager->getTranslationLanguageCodes();
  }

  public function getDefaultLanguage(): string
  {
    return $this->languageManager->getDefaultLanguageCode();
  }

  public function getCurrentLanguage(): string
  {
    return $this->languageManager->getCurrentLanguageCode();
  }

  public function getLanguageName(string $lang): string
  {
    return $this->languageManager->getLanguageName($lang);
  }

  public function getAttributeTranslations(int $attributeId): array
  {
    if (!$attributeId) {
      return [];
    }
    $translations = get_option(self::ATTRIBUTE_TRANSLATION_PREFIX . $attributeId, []);
    return is_array($translations) ? $translations : [];
  }

  public function saveAttributeTranslations(int $attributeId, array $translations): bool
  {
    if (!$attributeId) {
      return false;
    }
    $sanitizedTranslations = [];
    foreach ($translations as $lang => $translation) {
      if ($this->languageManager->isSupported($lang)) {
        $sanitizedTranslations[$lang] = sanitize_text_field($translation);
      }
    }
    return update_option(self::ATTRIBUTE_TRANSLATION_PREFIX . $attributeId, $sanitizedTranslations);
  }

  public function getTermTranslations(int $termId): array
  {
    if (!$termId) {
      return [];
    }
    $translations = get_term_meta($termId, self::TERM_META_KEY, true);
    return is_array($translations) ? $translations : [];
  }

  public function saveTermTranslations(int $termId, array $translations): bool
  {
    if (!$termId) {
      return false;
    }
    $sanitizedTranslations = [];
    foreach ($translations as $lang => $translation) {
      if ($this->languageManager->isSupported($lang)) {
        $sanitizedTranslations[$lang] = sanitize_text_field($translation);
      }
    }
    return update_term_meta($termId, self::TERM_META_KEY, $sanitizedTranslations);
  }

  public function getAttributeTaxonomies(): array
  {
    if (!function_exists('wc_get_attribute_taxonomies')) {
      return [];
    }
    $taxonomies = wc_get_attribute_taxonomies();
    return is_array($taxonomies) ? $taxonomies : [];
  }

  public function getAttributeIdFromTaxonomy(string $taxonomyName): int
  {
    if (!$taxonomyName || !function_exists('wc_attribute_taxonomy_id_by_name')) {
      return 0;
    }
    return wc_attribute_taxonomy_id_by_name(str_replace('pa_', '', $taxonomyName));
  }

  public function getAttribute(int $attributeId)
  {
    if (!$attributeId || !function_exists('wc_get_attribute')) {
      return null;
    }
    return wc_get_attribute($attributeId);
  }
}
