<?php

namespace App\Features\PageContentACF\FlexibleContentLayouts\Layouts;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

class Wysiwyg
{
  /**
   * Get the ACF layout fields for the WYSIWYG section.
   *
   * @param array $languageData An array containing language information.
   * @return array The ACF layout field group definition.
   */
  public static function getLayoutFields(array $languageData): array
  {
    $defaultLangCode = $languageData['default_code'];
    $defaultLangName = $languageData['default_name'];
    $translationLanguages = $languageData['translations'];

    $subFields = [];

    // --- Tab for Default Language ---
    $subFields[] = [
      'key' => 'field_wysiwyg_tab_content_' . $defaultLangCode,
      'label' => $defaultLangName . ' (Varsayılan)',
      'type' => 'tab',
      'placement' => 'top',
    ];

    // --- Default Language Field ---
    $subFields[] = [
      'key' => 'field_wysiwyg_content_editor',
      'label' => 'İçerik Editörü',
      'name' => 'content_editor',
      'type' => 'wysiwyg',
      'instructions' => 'Bu bölümün içeriğini buraya girin. Başlıklar, paragraflar, listeler vb. kullanabilirsiniz.',
      'required' => 1,
      'tabs' => 'all',
      'toolbar' => 'full',
      'media_upload' => 1,
      'delay' => 0,
    ];

    // --- Loop for Translation Language Fields ---
    foreach ($translationLanguages as $langCode => $langName) {
      $subFields[] = [
        'key' => 'field_wysiwyg_tab_content_' . $langCode,
        'label' => $langName,
        'type' => 'tab',
        'placement' => 'top',
      ];
      $subFields[] = [
        'key' => 'field_wysiwyg_content_editor_' . $langCode,
        'label' => 'İçerik Editörü (' . $langName . ')',
        'name' => 'content_editor_' . $langCode,
        'type' => 'wysiwyg',
        'instructions' => 'Çevrilmiş içeriği buraya girin.',
      ];
    }

    return [
      'key' => 'layout_wysiwyg_section',
      'name' => 'wysiwyg_section',
      'label' => 'Zengin Metin Editörü Bölümü',
      'display' => 'block',
      'sub_fields' => $subFields,
    ];
  }
}
