<?php

namespace App\Features\PageContentACF\FlexibleContentLayouts\Layouts;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

class RecentlyViewed
{
  /**
   * Get the ACF layout fields for the Recently Viewed Products section.
   */
  public static function getLayoutFields(array $languageData): array
  {
    $translationLanguages = $languageData['translations'];
    $mainSubFields = [];

    // --- Content Fields ---
    $mainSubFields[] = [
      'key' => 'field_rv_title',
      'label' => 'Bölüm Başlığı',
      'name' => 'title',
      'type' => 'text',
      'default_value' => 'Son Görüntülenenler',
      'required' => 1
    ];

    $mainSubFields[] = [
      'key' => 'field_rv_sub_title',
      'label' => 'Alt Başlık (Opsiyonel)',
      'name' => 'sub_title',
      'type' => 'text'
    ];

    // --- Translation Fields ---
    foreach ($translationLanguages as $langCode => $langName) {
      $mainSubFields[] = [
        'key' => 'field_rv_title_' . $langCode,
        'label' => 'Bölüm Başlığı (' . $langName . ')',
        'name' => 'title_' . $langCode,
        'type' => 'text'
      ];
      $mainSubFields[] = [
        'key' => 'field_rv_sub_title_' . $langCode,
        'label' => 'Alt Başlık (' . $langName . ')',
        'name' => 'sub_title_' . $langCode,
        'type' => 'text'
      ];
    }

    return [
      'key' => 'layout_recently_viewed_section',
      'name' => 'recently_viewed_section',
      'label' => 'Son Görüntülenen Ürünler',
      'display' => 'block',
      'sub_fields' => $mainSubFields,
    ];
  }
}
