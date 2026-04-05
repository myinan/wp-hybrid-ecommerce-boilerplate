<?php

namespace ClientTheme\Partials\PageContent;

// Import the Core plugin's DataTranslator class for type hinting
use App\Shared\Lang\DataTranslator;

if (!defined('ABSPATH')) exit;

class PagePartialsDataProvider
{
  private DataTranslator $dataTranslator;

  public function __construct(DataTranslator $dataTranslator)
  {
    $this->dataTranslator = $dataTranslator;
  }

  public function getCustomLayoutData(array $data, string $layoutName): array
  {
    switch ($layoutName) {
      case 'custom_promo_banner_section':
        return [
          // Automatically looks for 'title_en', 'title_de', etc., falling back to 'title'
          'title' => $this->dataTranslator->getSubField('title'),

          // Images usually don't need translation unless they contain baked-in text
          'image' => get_sub_field('image'),
        ];
      default:
        return $data;
    }
  }
}
