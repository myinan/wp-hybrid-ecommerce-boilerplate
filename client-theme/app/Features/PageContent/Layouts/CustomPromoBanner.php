<?php

namespace ClientTheme\Features\PageContent\Layouts;

if (!defined('ABSPATH')) exit;

class CustomPromoBanner
{
  public static function getLayoutFields(array $languageData): array
  {
    // Extract translation languages provided by the Core plugin
    $translationLanguages = $languageData['translations'] ?? [];

    $subFields = [
      [
        'key' => 'field_cpb_title',
        'label' => 'Promo Title',
        'name' => 'title',
        'type' => 'text',
        'required' => 1,
      ],
      [
        'key' => 'field_cpb_image',
        'label' => 'Promo Background Image',
        'name' => 'image',
        'type' => 'image',
        'return_format' => 'array',
      ],
    ];

    // Dynamically append translated fields for the title
    foreach ($translationLanguages as $langCode => $langName) {
      $subFields[] = [
        'key' => 'field_cpb_title_' . $langCode,
        'label' => 'Promo Title (' . $langName . ')',
        'name' => 'title_' . $langCode,
        'type' => 'text',
      ];
    }

    return [
      'key' => 'layout_custom_promo_banner_section',
      'name' => 'custom_promo_banner_section',
      'label' => 'Theme Custom: Promo Banner',
      'display' => 'block',
      'sub_fields' => $subFields,
    ];
  }
}
