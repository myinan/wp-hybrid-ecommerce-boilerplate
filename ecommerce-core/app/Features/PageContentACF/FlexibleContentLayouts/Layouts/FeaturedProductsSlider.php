<?php

namespace App\Features\PageContentACF\FlexibleContentLayouts\Layouts;

if (!defined('ABSPATH')) {
  exit;
}

class FeaturedProductsSlider
{
  public static function getLayoutFields(array $languageData): array
  {
    $translationLanguages = $languageData['translations'];
    $mainSubFields = [];

    // 1. Main Title
    $mainSubFields[] = [
      'key' => 'field_fps_title',
      'label' => 'Bölüm Başlığı',
      'name' => 'title',
      'type' => 'text',
      'default_value' => 'Trending Shop',
      'required' => 1
    ];

    // 2. Subtitle (Optional)
    $mainSubFields[] = [
      'key' => 'field_fps_sub_title',
      'label' => 'Alt Başlık (Opsiyonel)',
      'name' => 'sub_title',
      'type' => 'text'
    ];

    // Add translation fields for Title/Subtitle only
    foreach ($translationLanguages as $langCode => $langName) {
      $mainSubFields[] = [
        'key' => 'field_fps_title_' . $langCode,
        'label' => 'Bölüm Başlığı (' . $langName . ')',
        'name' => 'title_' . $langCode,
        'type' => 'text'
      ];
      $mainSubFields[] = [
        'key' => 'field_fps_sub_title_' . $langCode,
        'label' => 'Alt Başlık (' . $langName . ')',
        'name' => 'sub_title_' . $langCode,
        'type' => 'text'
      ];
    }

    return [
      'key' => 'layout_featured_products_slider',
      'name' => 'featured_products_slider_section', // Updated name
      'label' => 'Öne Çıkan Ürünler Slider (Grid)',
      'display' => 'block',
      'sub_fields' => $mainSubFields,
    ];
  }
}
