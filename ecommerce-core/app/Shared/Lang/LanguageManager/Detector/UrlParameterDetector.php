<?php

namespace App\Shared\Lang\LanguageManager\Detector;

class UrlParameterDetector implements LanguageDetectorInterface
{
  private string $paramName;

  public function __construct(string $paramName = 'lang')
  {
    $this->paramName = $paramName;
  }

  public function detect(): ?string
  {
    if (isset($_GET[$this->paramName]) && is_string($_GET[$this->paramName])) {
      return sanitize_key($_GET[$this->paramName]);
    }
    return null;
  }
}
