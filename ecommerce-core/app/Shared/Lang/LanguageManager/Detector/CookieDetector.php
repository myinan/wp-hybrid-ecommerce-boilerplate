<?php

namespace App\Shared\Lang\LanguageManager\Detector;

/**
 * Detects the language from a browser cookie.
 */
class CookieDetector implements LanguageDetectorInterface
{
  private string $cookieName;

  public function __construct(string $cookieName = 'preferred_language')
  {
    $this->cookieName = $cookieName;
  }

  public function detect(): ?string
  {
    if (isset($_COOKIE[$this->cookieName])) {
      // Sanitize the value read from the cookie
      return sanitize_text_field($_COOKIE[$this->cookieName]);
    }
    return null;
  }
}
