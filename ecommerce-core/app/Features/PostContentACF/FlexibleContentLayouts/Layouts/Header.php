<?php

namespace App\Features\PostContentACF\FlexibleContentLayouts\Layouts;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

class Header
{
  /**
   * Get the ACF layout fields for a Header block.
   */
  public static function getLayoutFields(array $languageData): array
  {
    $translationLanguages = $languageData['translations'];
    $mainSubFields = [];

    // --- Content Fields ---
    $mainSubFields[] = ['key' => 'field_pc_header_title', 'label' => 'Başlık', 'name' => 'title', 'type' => 'text', 'required' => 1];
    $mainSubFields[] = [
      'key' => 'field_pc_header_show_separator',
      'label' => 'Ayırıcı Çizgiyi Göster',
      'name' => 'show_separator',
      'type' => 'true_false',
      'ui' => 1,
      'default_value' => 1,
    ];

    // --- Translation Fields for Main Content ---
    foreach ($translationLanguages as $langCode => $langName) {
      $mainSubFields[] = ['key' => 'field_pc_header_title_' . $langCode, 'label' => 'Başlık (' . $langName . ')', 'name' => 'title_' . $langCode, 'type' => 'text'];
    }

    return [
      'key' => 'layout_post_header',
      'name' => 'post_header',
      'label' => 'Başlık',
      'display' => 'block',
      'sub_fields' => $mainSubFields,
    ];
  }
}
