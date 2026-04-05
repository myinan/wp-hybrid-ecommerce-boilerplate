<?php

namespace App\Features\PageContentACF\FlexibleContentLayouts;

use App\Shared\Lang\LanguageManager\LanguageManagerInterface;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Manages the registration and retrieval of ACF Flexible Content Layout definitions.
 */
class FlexibleContentLayoutsRegistry
{
  private array $layouts = [];
  private LanguageManagerInterface $languageManager;

  public function __construct(LanguageManagerInterface $languageManager)
  {
    $this->languageManager = $languageManager;
  }

  public function register(string $key, string $className): void
  {
    if (class_exists($className) && !isset($this->layouts[$key])) {
      $this->layouts[$key] = $className;
    }
  }

  /**
   * Get layout fields for a specific set of keys.
   *
   * @param array $keys An array of layout keys to retrieve.
   * @return array An array of ACF layout field definitions.
   */
  public function getLayoutFieldsByKeys(array $keys): array
  {
    $fields = [];
    $languageData = $this->getLayoutLanguageData();

    foreach ($keys as $key) {
      if (isset($this->layouts[$key]) && class_exists($this->layouts[$key])) {
        $className = $this->layouts[$key];
        if (method_exists($className, 'getLayoutFields')) {
          $layoutFields = $className::getLayoutFields($languageData);

          // Allow client themes to modify or add fields to a specific layout definition
          $layoutFields = apply_filters('ecommerce_core_acf_layout_fields', $layoutFields, $key, $languageData);

          if ($layoutFields) {
            $fields[] = $layoutFields;
          }
        }
      }
    }
    return $fields;
  }

  /**
   * Get all registered layout keys.
   *
   * @return array An array of the registered string keys.
   */
  public function getAllLayoutKeys(): array
  {
    return array_keys($this->layouts);
  }

  /**
   * Prepares a structured language data array specifically for ACF flexible content layouts.
   *
   * @return array The structured language data.
   */
  private function getLayoutLanguageData(): array
  {
    $defaultLangCode = $this->languageManager->getDefaultLanguageCode();
    $translationLangCodes = $this->languageManager->getTranslationLanguageCodes();

    $translations = [];
    foreach ($translationLangCodes as $code) {
      $translations[$code] = $this->languageManager->getLanguageName($code);
    }

    return [
      'default_code' => $defaultLangCode,
      'default_name' => $this->languageManager->getLanguageName($defaultLangCode),
      'translations' => $translations,
    ];
  }
}
