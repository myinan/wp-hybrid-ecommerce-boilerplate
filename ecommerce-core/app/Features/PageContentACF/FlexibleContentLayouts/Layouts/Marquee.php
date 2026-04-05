<?php

namespace App\Features\PageContentACF\FlexibleContentLayouts\Layouts;

if (!defined('ABSPATH')) {
  exit;
}

class Marquee
{
  /**
   * Get the ACF layout fields for the infinite scrolling marquee.
   */
  public static function getLayoutFields(array $languageData): array
  {
    $translationLanguages = $languageData['translations'];

    // Sub-fields for the repeater
    $repeaterSubFields = [
      [
        'key' => 'field_mq_text',
        'label' => 'Metin',
        'name' => 'text',
        'type' => 'text',
        'required' => 1,
      ]
    ];

    // Add translation fields for the repeater text
    foreach ($translationLanguages as $langCode => $langName) {
      $repeaterSubFields[] = [
        'key' => 'field_mq_text_' . $langCode,
        'label' => 'Metin (' . $langName . ')',
        'name' => 'text_' . $langCode,
        'type' => 'text',
      ];
    }

    return [
      'key' => 'layout_marquee_section',
      'name' => 'marquee_section',
      'label' => 'Kayan Yazı (Marquee)',
      'display' => 'block',
      'sub_fields' => [
        [
          'key' => 'field_mq_bg_color',
          'label' => 'Arkaplan Rengi',
          'name' => 'background_color',
          'type' => 'color_picker',
          'default_value' => '#ffffff',
          'wrapper' => ['width' => '50'],
        ],
        [
          'key' => 'field_mq_text_color',
          'label' => 'Yazı ve İkon Rengi',
          'name' => 'text_color',
          'type' => 'color_picker',
          'default_value' => '#000000',
          'wrapper' => ['width' => '50'],
        ],
        [
          'key' => 'field_mq_items',
          'label' => 'Yazı Öğeleri',
          'name' => 'marquee_items',
          'type' => 'repeater',
          'instructions' => 'Sırasıyla dönecek olan metinleri ekleyin.',
          'button_label' => 'Metin Ekle',
          'layout' => 'table',
          'min' => 1,
          'sub_fields' => $repeaterSubFields,
        ],
      ],
    ];
  }
}
