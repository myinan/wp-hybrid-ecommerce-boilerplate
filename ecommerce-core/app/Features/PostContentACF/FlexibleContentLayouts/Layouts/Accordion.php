<?php

namespace App\Features\PostContentACF\FlexibleContentLayouts\Layouts;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

class Accordion
{
  public static function getLayoutFields(array $languageData): array
  {
    $translationLanguages = $languageData['translations'];
    $mainSubFields = [];

    // --- Accordion Items Repeater ---
    $repeaterSubFields = [
      ['key' => 'field_pc_accordion_item_title', 'label' => 'Akordiyon Başlığı', 'name' => 'title', 'type' => 'text'],
      ['key' => 'field_pc_accordion_item_content', 'label' => 'Akordiyon İçeriği', 'name' => 'content', 'type' => 'wysiwyg', 'tabs' => 'all', 'toolbar' => 'full', 'media_upload' => 1],
    ];
    foreach ($translationLanguages as $langCode => $langName) {
      $repeaterSubFields[] = ['key' => 'field_pc_accordion_item_title_' . $langCode, 'label' => 'Akordiyon Başlığı (' . $langName . ')', 'name' => 'title_' . $langCode, 'type' => 'text'];
      $repeaterSubFields[] = ['key' => 'field_pc_accordion_item_content_' . $langCode, 'label' => 'Akordiyon İçeriği (' . $langName . ')', 'name' => 'content_' . $langCode, 'type' => 'wysiwyg'];
    }
    $mainSubFields[] = [
      'key' => 'field_pc_accordion_items',
      'label' => 'Akordiyon Öğeleri',
      'name' => 'items',
      'type' => 'repeater',
      'layout' => 'block',
      'button_label' => 'Öğe Ekle',
      'sub_fields' => $repeaterSubFields,
    ];

    return [
      'key' => 'layout_post_accordion',
      'name' => 'post_accordion',
      'label' => 'Akordiyon Bölümü',
      'display' => 'block',
      'sub_fields' => $mainSubFields,
    ];
  }
}
