<?php

namespace App\Shared\Lang\LanguageManager;

use App\Shared\Lang\LanguageManager\Detector\LanguageDetectorInterface;
use App\Shared\Lang\LanguageManager\Detector\UrlParameterDetector;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

class LanguageManager implements LanguageManagerInterface
{
  private LanguageConfig $config;
  private ?string $currentLanguageCache = null;

  /**
   * @var LanguageDetectorInterface[]
   */
  private array $detectors;

  public function __construct(LanguageConfig $config, array $detectors = [])
  {
    $this->config = $config;
    $this->detectors = $detectors;

    // Hook the cookie-setting method to run early.
    add_action('init', [$this, 'setInitialLanguageCookie'], 1);

    // Change the backend system locale based on the detected language.
    // This ensures AJAX errors and Emails sent during this request use the correct language.
    add_filter('locale', [$this, 'applyWordPressLocale'], 10);
  }

  /**
   * Sets the initial language preference cookie for first-time visitors.
   */
  public function setInitialLanguageCookie(): void
  {
    if (!$this->isActive() || isset($_COOKIE['preferred_language'])) {
      return;
    }

    $initialLang = defined('INITIAL_LANGUAGE_PREFERENCE') && INITIAL_LANGUAGE_PREFERENCE
      ? INITIAL_LANGUAGE_PREFERENCE
      : $this->getDefaultLanguageCode();

    // Filter: Allow themes to implement custom initial detection (e.g. GeoIP)
    $initialLang = apply_filters('ecommerce_core_initial_language_preference', $initialLang);

    if ($this->isSupported($initialLang)) {
      $this->updateLanguageCookie($initialLang);
      // Manually set the cookie for the current request so the detector finds it
      $_COOKIE['preferred_language'] = $initialLang;
    }
  }

  /**
   * Helper method to set or update the language preference cookie.
   *
   * @param string $langCode The language code to save.
   */
  private function updateLanguageCookie(string $langCode): void
  {
    // Do not set cookie if headers have already been sent
    if (headers_sent()) {
      return;
    }

    if (isset($_COOKIE['preferred_language']) && $_COOKIE['preferred_language'] === $langCode) {
      return; // No need to set the cookie if it's already correct.
    }

    setcookie(
      'preferred_language',
      $langCode,
      [
        'expires' => time() + (365 * 24 * 60 * 60), // 1 year
        'path' => '/',
        'samesite' => 'Lax'
      ]
    );
  }

  /**
   * Filter callback to switch WordPress locale.
   *
   * @param string $locale The current locale (e.g., 'en_US').
   * @return string The modified locale.
   */
  public function applyWordPressLocale(string $locale): string
  {
    if (!$this->isActive()) {
      return $locale;
    }

    // IMPORTANT: If WordPress or a plugin (like WooCommerce) has explicitly switched
    // the locale for a specific task (e.g., sending an Admin email), we must respect
    // that switch and NOT override it with the user's browser preference.
    // FIX: Check if the global $wp_locale_switcher exists before calling is_locale_switched()
    global $wp_locale_switcher;
    if (isset($wp_locale_switcher) && function_exists('is_locale_switched') && is_locale_switched()) {
      return $locale;
    }

    // Detect language using the existing logic (URL > Cookie)
    $currentCode = $this->getCurrentLanguageCode();

    // Use the map from the config object
    if (isset($this->config->localeMap[$currentCode])) {
      return $this->config->localeMap[$currentCode];
    }

    return $locale;
  }

  /**
   * Gets the language code for the current request by iterating through detectors.
   *
   * @return string The determined language code.
   */
  public function getCurrentLanguageCode(): string
  {
    if ($this->currentLanguageCache !== null) {
      return $this->currentLanguageCache;
    }

    if (!$this->isActive()) {
      $this->currentLanguageCache = $this->getDefaultLanguageCode();
      return $this->currentLanguageCache;
    }

    // --- Use the detector loop to find the language ---
    foreach ($this->detectors as $detector) {
      $lang = $detector->detect();
      if ($lang && $this->isSupported($lang)) {
        $this->currentLanguageCache = $lang;

        // If the language came from the URL, update the cookie preference for subsequent visits.
        if ($detector instanceof UrlParameterDetector) {
          $this->updateLanguageCookie($lang);
        }

        // Filter: Allow themes to override the final detected language logic
        return apply_filters('ecommerce_core_current_language_code', $lang);
      }
    }

    // Fallback to Default Language
    $this->currentLanguageCache = $this->getDefaultLanguageCode();

    // Filter: Allow themes to override the final detected language logic
    return apply_filters('ecommerce_core_current_language_code', $this->currentLanguageCache);
  }

  public function isActive(): bool
  {
    return $this->config->isActive;
  }

  public function getSupportedLanguageCodes(): array
  {
    return $this->config->supportedLanguages;
  }

  public function getTranslationLanguageCodes(): array
  {
    if (!$this->isActive()) {
      return [];
    }
    return array_filter($this->getSupportedLanguageCodes(), function ($langCode) {
      return $langCode !== $this->getDefaultLanguageCode();
    });
  }

  public function getDefaultLanguageCode(): string
  {
    return $this->config->defaultLanguage;
  }

  public function isSupported(string $langCode): bool
  {
    return in_array($langCode, $this->getSupportedLanguageCodes());
  }

  public function getLanguageName(string $langCode): string
  {
    return $this->config->languageNames[$langCode] ?? $langCode;
  }

  public function getLanguageNamesMap(): array
  {
    return $this->config->languageNames;
  }
}
