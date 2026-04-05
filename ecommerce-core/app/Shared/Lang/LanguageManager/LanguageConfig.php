<?php

namespace App\Shared\Lang\LanguageManager;

/**
 * A simple Data Transfer Object (DTO) to hold language configuration.
 * This keeps the LanguageManager clean of how configuration is loaded.
 */
final class LanguageConfig
{
  public bool $isActive;
  public array $supportedLanguages;
  public string $defaultLanguage;
  public array $languageNames;
  public array $localeMap;

  public function __construct(
    bool $isActive,
    array $supported,
    string $default,
    array $names,
    array $localeMap = []
  ) {
    $this->isActive = $isActive;
    $this->supportedLanguages = $supported;
    $this->defaultLanguage = $default;
    $this->languageNames = $names;
    $this->localeMap = $localeMap;
  }
}
