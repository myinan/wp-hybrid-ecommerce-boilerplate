<?php

namespace App\Shared\Lang\StaticTranslator;

use App\Shared\Lang\LanguageManager\LanguageManagerInterface;
use App\Shared\Logger\LoggerInterface;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

class StaticTranslator implements StaticTranslatorInterface
{
  private LanguageManagerInterface $languageManager;
  private LoggerInterface $logger;
  private array $translations = [];

  public function __construct(LanguageManagerInterface $languageManager, LoggerInterface $logger)
  {
    $this->languageManager = $languageManager;
    $this->logger = $logger;
    add_action('init', [$this, 'loadTranslations'], 10);
  }

  public function loadTranslations(): void
  {
    $defaultDir = ECOMMERCE_CORE_DIR . 'app/Shared/Lang/StaticTranslator/translations/';

    // Filter: Allow themes to change the translation directory or point to a merged file
    $translationsDir = apply_filters('ecommerce_core_static_translations_dir', $defaultDir);

    $supportedLanguageCodes = $this->languageManager->getSupportedLanguageCodes();
    $this->translations = [];

    foreach ($supportedLanguageCodes as $langCode) {
      $filePath = $translationsDir . $langCode . '.json';

      // Filter: Allow specific override of a single language file path
      $filePath = apply_filters('ecommerce_core_static_translation_file', $filePath, $langCode);

      if (file_exists($filePath)) {
        $jsonContent = file_get_contents($filePath);
        if ($jsonContent === false) {
          $this->logger->warning('StaticTranslator: Could not read translations file.', ['path' => $filePath]);
          continue;
        }
        $decodedTranslations = json_decode($jsonContent, true);

        if (json_last_error() === JSON_ERROR_NONE && is_array($decodedTranslations)) {
          // Filter: Allow themes to modify the loaded array directly (e.g. merging PHP arrays)
          $this->translations[$langCode] = apply_filters('ecommerce_core_loaded_translations', $decodedTranslations, $langCode);
        } else {
          $this->logger->error('StaticTranslator: JSON Decode Error.', [
            'path' => $filePath,
            'error' => json_last_error_msg()
          ]);
        }
      }
    }
  }

  /**
   * Central private method to find a translation value (string or array).
   * It handles the logic for traversing keys and falling back to the default language.
   */
  private function resolve(string $key, ?string $langCode = null)
  {
    $currentLangCode = $langCode ?? $this->languageManager->getCurrentLanguageCode();
    $defaultLangCode = $this->languageManager->getDefaultLanguageCode();
    $keys = explode('.', $key);

    // Attempt to find in the current language
    $value = $this->translations[$currentLangCode] ?? [];
    foreach ($keys as $k) {
      if (!is_array($value) || !isset($value[$k])) {
        $value = null; // Not found
        break;
      }
      $value = $value[$k];
    }

    // If not found and we're not on the default language, try the default language
    if ($value === null && $currentLangCode !== $defaultLangCode) {
      $value = $this->translations[$defaultLangCode] ?? [];
      foreach ($keys as $k) {
        if (!is_array($value) || !isset($value[$k])) {
          $value = null; // Not found in default either
          break;
        }
        $value = $value[$k];
      }
    }

    return $value;
  }

  public function get(string $key, array $replacements = [], ?string $langCode = null): string
  {
    $value = $this->resolve($key, $langCode);

    // If the resolved value is not a string, return the key as a fallback.
    if (!is_string($value)) {
      // Filter: Allow fallback/override if key not found
      return apply_filters('ecommerce_core_translation_missing', $key, $langCode);
    }

    // If no replacements are needed, return the value directly.
    if (empty($replacements)) {
      return apply_filters('ecommerce_core_translation_string', $value, $key, $langCode);
    }

    // Prepare the placeholders for str_replace.
    $placeholders = [];
    foreach ($replacements as $placeholderKey => $replacementValue) {
      $placeholders['{{' . $placeholderKey . '}}'] = $replacementValue;
    }

    $finalString = str_replace(array_keys($placeholders), array_values($placeholders), $value);

    // Filter: Final modification of the translated, interpolated string
    return apply_filters('ecommerce_core_translation_string', $finalString, $key, $langCode);
  }

  public function getArray(string $key, ?string $langCode = null): array
  {
    $value = $this->resolve($key, $langCode);

    // If the resolved value is not an array, return an empty array for type safety.
    return is_array($value) ? $value : [];
  }
}
