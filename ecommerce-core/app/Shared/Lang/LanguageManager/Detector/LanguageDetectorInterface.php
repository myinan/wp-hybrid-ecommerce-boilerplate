<?php

namespace App\Shared\Lang\LanguageManager\Detector;

/**
 * Interface for language detection strategies.
 */
interface LanguageDetectorInterface
{
  /**
   * Attempts to detect the user's preferred language.
   *
   * @return string|null The language code if found, otherwise null.
   */
  public function detect(): ?string;
}
