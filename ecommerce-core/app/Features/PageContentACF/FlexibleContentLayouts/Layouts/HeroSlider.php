<?php

namespace App\Features\PageContentACF\FlexibleContentLayouts\Layouts;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

class HeroSlider
{
  /**
   * Get the ACF layout fields for the Hero Slider section.
   * This refactored version uses a single repeater for simplicity.
   *
   * @param array $languageData An array containing language information.
   * @return array The ACF layout field group definition.
   */
  public static function getLayoutFields(array $languageData): array
  {
    $translationLanguages = $languageData['translations'];

    // --- Sub-fields for the main Slides repeater ---
    $slideSubFields = [];

    $slideSubFields[] = [
      'key' => 'field_hs_image_desktop',
      'label' => 'Arkaplan Görseli (Desktop)',
      'name' => 'image_desktop',
      'type' => 'image',
      'return_format' => 'array',
      'required' => 1,
      'instructions' => 'Geniş ekranlarda gösterilecek ana görsel. (Önerilen Oran: 21:9 - Örn: 1920x820px)'
    ];

    $slideSubFields[] = [
      'key' => 'field_hs_image_mobile',
      'label' => 'Arkaplan Görseli (Mobil)',
      'name' => 'image_mobile',
      'type' => 'image',
      'return_format' => 'array',
      'required' => 0,
      'instructions' => 'Mobil cihazlarda gösterilecek görsel (isteğe bağlı). (Önerilen Oran: 1:1 - Örn: 800x800px)'
    ];

    // --- Global Slide Link ---
    $slideSubFields[] = [
      'key' => 'field_hs_link',
      'label' => 'Slayt Bağlantısı (Link)',
      'name' => 'link',
      'type' => 'link',
      'return_format' => 'array',
      'instructions' => 'Tüm slayt alanına uygulanacak bağlantı.',
      'required' => 0,
    ];

    // --- Content Fields ---
    $slideSubFields[] = ['key' => 'field_hs_sub_title', 'label' => 'Alt Başlık', 'name' => 'sub_title', 'type' => 'text'];
    $slideSubFields[] = ['key' => 'field_hs_title', 'label' => 'Ana Başlık', 'name' => 'title', 'type' => 'textarea', 'rows' => 2];
    $slideSubFields[] = ['key' => 'field_hs_button_text', 'label' => 'Buton Metni', 'name' => 'button_text', 'type' => 'text'];

    // Add translation fields for each text-based sub-field
    foreach ($translationLanguages as $langCode => $langName) {
      $slideSubFields[] = ['key' => 'field_hs_sub_title_' . $langCode, 'label' => 'Alt Başlık (' . $langName . ')', 'name' => 'sub_title_' . $langCode, 'type' => 'text'];
      $slideSubFields[] = ['key' => 'field_hs_title_' . $langCode, 'label' => 'Ana Başlık (' . $langName . ')', 'name' => 'title_' . $langCode, 'type' => 'textarea', 'rows' => 2];
      $slideSubFields[] = ['key' => 'field_hs_button_text_' . $langCode, 'label' => 'Buton Metni (' . $langName . ')', 'name' => 'button_text_' . $langCode, 'type' => 'text'];
    }

    // --- Main layout definition ---
    return [
      'key' => 'layout_hero_slider_section',
      'name' => 'hero_slider_section',
      'label' => 'Manşet Slider',
      'display' => 'block',
      'sub_fields' => [
        [
          'key' => 'field_hs_slides',
          'label' => 'Slaytlar',
          'name' => 'slides',
          'type' => 'repeater',
          'layout' => 'block',
          'button_label' => 'Slayt Ekle',
          'sub_fields' => $slideSubFields,
        ],
      ],
    ];
  }
}
