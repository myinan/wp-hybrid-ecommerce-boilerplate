<?php

namespace App\Shared\Lang\LanguageManager;

interface LanguageManagerInterface
{
  /**
   * Checks if the multi-language system is active.
   */
  public function isActive(): bool;

  /**
   * Gets the language code for the current request (e.g., 'en', 'tr').
   */
  public function getCurrentLanguageCode(): string;

  /**
   * Gets the default language code for the site.
   */
  public function getDefaultLanguageCode(): string;

  /**
   * Gets an array of all supported language codes.
   * @return string[] e.g., ['tr', 'en']
   */
  public function getSupportedLanguageCodes(): array;

  /**
   * Gets an array of language codes that require translation (i.e., all supported codes except the default).
   * @return string[]
   */
  public function getTranslationLanguageCodes(): array;

  /**
   * Gets the human-readable name for a specific language code.
   * @param string $langCode The language code (e.g., 'en').
   * @return string The language name (e.g., 'English').
   */
  public function getLanguageName(string $langCode): string;

  /**
   * Gets a map of all supported language codes to their human-readable names.
   * @return array<string, string> e.g., ['tr' => 'Türkçe', 'en' => 'English']
   */
  public function getLanguageNamesMap(): array;

  /**
   * Checks if a given language code is supported by the site.
   * @param string $langCode The language code to check.
   */
  public function isSupported(string $langCode): bool;
}
