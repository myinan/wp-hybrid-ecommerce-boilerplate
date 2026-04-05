<?php

namespace App\Features\PageContentACF\FlexibleContentLayouts\Layouts;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

class HeroBento
{
  public static function getLayoutFields(array $languageData): array
  {
    $translationLanguages = $languageData['translations'];

    // Helper to create banner fields to avoid repetition
    $createBannerFields = function ($prefix, $labelPrefix) use ($translationLanguages) {
      $fields = [
        [
          'key' => "field_{$prefix}_image",
          'label' => 'Görsel',
          'name' => 'image',
          'type' => 'image',
          'return_format' => 'array',
          'required' => 1,
        ],
        [
          'key' => "field_{$prefix}_sub_title",
          'label' => 'Alt Başlık (Üst)',
          'name' => 'sub_title',
          'type' => 'text',
        ],
        [
          'key' => "field_{$prefix}_title",
          'label' => 'Başlık',
          'name' => 'title',
          'type' => 'textarea',
          'rows' => 2,
        ],
        [
          'key' => "field_{$prefix}_price_text",
          'label' => 'Fiyat / Alt Metin',
          'name' => 'price_text',
          'type' => 'text',
          'instructions' => 'Örn: Starting at $175',
        ],
        [
          'key' => "field_{$prefix}_link",
          'label' => 'Bağlantı',
          'name' => 'link',
          'type' => 'link',
          'return_format' => 'array',
        ],
        [
          'key' => "field_{$prefix}_text_color",
          'label' => 'Metin Rengi',
          'name' => 'text_color',
          'type' => 'select',
          'choices' => [
            'light' => 'Açık (Beyaz)',
            'dark' => 'Koyu (Siyah)',
          ],
          'default_value' => 'light',
          'ui' => 1,
        ]
      ];

      foreach ($translationLanguages as $langCode => $langName) {
        $fields[] = ['key' => "field_{$prefix}_sub_title_" . $langCode, 'label' => "Alt Başlık ({$langName})", 'name' => 'sub_title_' . $langCode, 'type' => 'text'];
        $fields[] = ['key' => "field_{$prefix}_title_" . $langCode, 'label' => "Başlık ({$langName})", 'name' => 'title_' . $langCode, 'type' => 'textarea', 'rows' => 2];
        $fields[] = ['key' => "field_{$prefix}_price_text_" . $langCode, 'label' => "Fiyat Metni ({$langName})", 'name' => 'price_text_' . $langCode, 'type' => 'text'];
      }

      return [
        'key' => "field_{$prefix}_group",
        'label' => $labelPrefix,
        'name' => $prefix,
        'type' => 'group',
        'layout' => 'block',
        'sub_fields' => $fields,
      ];
    };

    return [
      'key' => 'layout_hero_bento_section',
      'name' => 'hero_bento_section',
      'label' => 'Hero Bento (Grid Slider)',
      'display' => 'block',
      'sub_fields' => [
        // 1. Slider Repeater
        [
          'key' => 'field_hb_slides',
          'label' => 'Slider Alanı (Sol Büyük)',
          'name' => 'slides',
          'type' => 'repeater',
          'layout' => 'block',
          'button_label' => 'Slayt Ekle',
          'sub_fields' => [
            ['key' => 'field_hb_slide_image', 'label' => 'Görsel', 'name' => 'image', 'type' => 'image', 'return_format' => 'array', 'required' => 1],
            ['key' => 'field_hb_slide_sub', 'label' => 'Alt Başlık', 'name' => 'sub_title', 'type' => 'text'],
            ['key' => 'field_hb_slide_title', 'label' => 'Başlık', 'name' => 'title', 'type' => 'textarea', 'rows' => 2],
            ['key' => 'field_hb_slide_desc', 'label' => 'Açıklama', 'name' => 'description', 'type' => 'textarea', 'rows' => 2],
            ['key' => 'field_hb_slide_btn', 'label' => 'Buton', 'name' => 'button', 'type' => 'link'],
            // Translations
            ...array_map(function ($langCode) use ($translationLanguages) {
              return ['key' => 'field_hb_slide_sub_' . $langCode, 'label' => "Alt Başlık ({$translationLanguages[$langCode]})", 'name' => 'sub_title_' . $langCode, 'type' => 'text'];
            }, array_keys($translationLanguages)),
            ...array_map(function ($langCode) use ($translationLanguages) {
              return ['key' => 'field_hb_slide_title_' . $langCode, 'label' => "Başlık ({$translationLanguages[$langCode]})", 'name' => 'title_' . $langCode, 'type' => 'textarea', 'rows' => 2];
            }, array_keys($translationLanguages)),
            ...array_map(function ($langCode) use ($translationLanguages) {
              return ['key' => 'field_hb_slide_desc_' . $langCode, 'label' => "Açıklama ({$translationLanguages[$langCode]})", 'name' => 'description_' . $langCode, 'type' => 'textarea', 'rows' => 2];
            }, array_keys($translationLanguages)),
          ],
        ],
        // 2. Middle Banner
        $createBannerFields('hb_middle', 'Orta Banner (Dikey)'),
        // 3. Top Right Banner
        $createBannerFields('hb_top_right', 'Sağ Üst Banner'),
        // 4. Bottom Right Banner
        $createBannerFields('hb_bottom_right', 'Sağ Alt Banner'),
      ],
    ];
  }
}
