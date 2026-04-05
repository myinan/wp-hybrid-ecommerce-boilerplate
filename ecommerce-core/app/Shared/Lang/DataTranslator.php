<?php

namespace App\Shared\Lang;

use App\Shared\Lang\LanguageManager\LanguageManagerInterface;

/**
 * Service for extracting translated values from various data sources.
 * Handles array lookups, ACF sub-fields, and ACF options.
 */
class DataTranslator
{
  private LanguageManagerInterface $languageManager;

  public function __construct(LanguageManagerInterface $languageManager)
  {
    $this->languageManager = $languageManager;
  }

  /**
   * Get a translated value from a data array.
   * 
   * @param array  $source  The source array.
   * @param string $baseKey The base key of the field (without language suffix).
   * @return mixed The translated value or the default value.
   */
  public function getValue(array $source, string $baseKey)
  {
    $currentLang = $this->languageManager->getCurrentLanguageCode();
    $defaultLang = $this->languageManager->getDefaultLanguageCode();

    $value = $source[$baseKey] ?? '';

    if ($currentLang !== $defaultLang) {
      $translatedKey = $baseKey . '_' . $currentLang;
      if (!empty($source[$translatedKey])) {
        $value = $source[$translatedKey];
      }
    }

    return $value;
  }

  /**
   * Get a translated ACF field value from a specific Post ID.
   * Wrapper for get_field().
   * 
   * @param string $baseFieldName The field name without language suffix.
   * @param mixed $postId The post ID (optional, defaults to current post).
   * @return mixed The value.
   */
  public function getField(string $baseFieldName, $postId = false)
  {
    if (!function_exists('get_field')) return '';

    $currentLang = $this->languageManager->getCurrentLanguageCode();
    $defaultLang = $this->languageManager->getDefaultLanguageCode();
    $value = '';

    // Try to fetch the translated field first (e.g., 'page_title_en')
    if ($currentLang !== $defaultLang) {
      $translatedValue = get_field($baseFieldName . '_' . $currentLang, $postId);
      if (!empty($translatedValue)) {
        $value = $translatedValue;
      }
    }

    // Fallback to the base field name (default language)
    if (empty($value)) {
      $value = get_field($baseFieldName, $postId);
    }

    return $value;
  }

  /**
   * Get a translated ACF Option field value.
   * Relies on ACF's get_field() with 'option'.
   */
  public function getOption(string $baseFieldName)
  {
    if (!function_exists('get_field')) return '';

    $currentLang = $this->languageManager->getCurrentLanguageCode();
    $defaultLang = $this->languageManager->getDefaultLanguageCode();
    $value = '';

    if ($currentLang !== $defaultLang) {
      $translatedValue = get_field($baseFieldName . '_' . $currentLang, 'option');
      if (!empty($translatedValue)) {
        $value = $translatedValue;
      }
    }

    if (empty($value)) {
      $value = get_field($baseFieldName, 'option');
    }

    return $value;
  }

  /**
   * Get a translated ACF sub-field value (for repeaters/flexible content).
   * Relies on ACF's get_sub_field() context.
   */
  public function getSubField(string $baseFieldName)
  {
    if (!function_exists('get_sub_field')) return '';

    $currentLang = $this->languageManager->getCurrentLanguageCode();
    $defaultLang = $this->languageManager->getDefaultLanguageCode();
    $value = '';

    if ($currentLang !== $defaultLang) {
      $translatedValue = get_sub_field($baseFieldName . '_' . $currentLang);
      if (!empty($translatedValue)) {
        $value = $translatedValue;
      }
    }

    if (empty($value)) {
      $value = get_sub_field($baseFieldName);
    }

    return $value;
  }
}
