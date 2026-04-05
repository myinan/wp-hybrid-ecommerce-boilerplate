<?php

namespace App\Features\PageContentACF\FlexibleContentLayouts\Layouts;

if (!defined('ABSPATH')) {
  exit;
}

class CategoriesSlider
{
  public static function getLayoutFields(array $languageData): array
  {
    $mainSubFields = [];

    // --- Repeater for Category Selection ---
    $mainSubFields[] = [
      'key' => 'field_catsl_items',
      'label' => 'Kategoriler',
      'name' => 'categories',
      'type' => 'repeater',
      'layout' => 'table',
      'button_label' => 'Kategori Ekle',
      'sub_fields' => [
        [
          'key' => 'field_catsl_item_term',
          'label' => 'Kategori Seçin',
          'name' => 'category_term',
          'type' => 'taxonomy',
          'taxonomy' => 'product_cat',
          'field_type' => 'select',
          'allow_null' => 0,
          'add_term' => 0,
          'save_terms' => 0,
          'load_terms' => 0,
          'return_format' => 'id',
        ]
      ]
    ];

    return [
      'key' => 'layout_categories_slider_section',
      'name' => 'categories_slider_section',
      'label' => 'Kategori Slider',
      'display' => 'block',
      'sub_fields' => $mainSubFields,
    ];
  }
}
