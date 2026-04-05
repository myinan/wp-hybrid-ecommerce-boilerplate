<?php

namespace App\Features\PostContentACF\FlexibleContentLayouts\Layouts;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

class Wysiwyg
{
  /**
   * Get the ACF layout fields for the WYSIWYG section.
   */
  public static function getLayoutFields(array $languageData): array
  {
    $translationLanguages = $languageData['translations'];
    $mainSubFields = [];

    // --- Default Language Field ---
    $mainSubFields[] = [
      'key' => 'field_pc_wysiwyg_content_editor',
      'label' => 'İçerik Editörü',
      'name' => 'content_editor',
      'type' => 'wysiwyg',
      'instructions' => 'Bu bölümün ana içeriğini girin.',
      'required' => 1,
      'tabs' => 'all',
      'toolbar' => 'full',
      'media_upload' => 1,
    ];

    // --- Translation Fields ---
    foreach ($translationLanguages as $langCode => $langName) {
      $mainSubFields[] = [
        'key' => 'field_pc_wysiwyg_content_editor_' . $langCode,
        'label' => 'İçerik Editörü (' . $langName . ')',
        'name' => 'content_editor_' . $langCode,
        'type' => 'wysiwyg',
        'instructions' => 'Çevrilmiş içeriği buraya girin.',
      ];
    }

    return [
      'key' => 'layout_post_wysiwyg',
      'name' => 'post_wysiwyg',
      'label' => 'Zengin Metin Editörü (WYSIWYG)',
      'display' => 'block',
      'sub_fields' => $mainSubFields,
    ];
  }
}
