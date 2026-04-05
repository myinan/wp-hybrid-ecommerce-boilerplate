<?php

namespace App\Shared\Lang\StaticTranslator;

interface StaticTranslatorInterface
{
  /**
   * Gets a translated string for a given key.
   *
   * @param string $key The dot-notation key for the string (e.g., 'footer.title').
   * @param array $replacements Associative array for placeholder replacements.
   * @param string|null $langCode Optional language code to override the current one.
   * @return string The translated string, or the key itself if not found.
   */
  public function get(string $key, array $replacements = [], ?string $langCode = null): string;

  /**
   * Gets a translated array (section) for a given key.
   *
   * @param string $key The dot-notation key for the array (e.g., 'contactForm.validation').
   * @param string|null $langCode Optional language code to override the current one.
   * @return array The translated array, or an empty array if not found.
   */
  public function getArray(string $key, ?string $langCode = null): array;
}
