<?php

namespace App\Features\PageContentACF\FlexibleContentLayouts\Layouts;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

class CtaSlider
{
  /**
   * Get the ACF layout fields for the CTA Slider section.
   */
  public static function getLayoutFields(array $languageData): array
  {
    $translationLanguages = $languageData['translations'];

    // --- Sub-fields for the main Slides repeater ---
    $slideSubFields = [];
    $slideSubFields[] = ['key' => 'field_cs_image_desktop', 'label' => 'Arkaplan Görseli (Desktop)', 'name' => 'image_desktop', 'type' => 'image', 'return_format' => 'array', 'required' => 1, 'instructions' => 'Geniş ekranlarda gösterilecek ana görsel. (max-width: 1440px, height: 350px)'];
    $slideSubFields[] = ['key' => 'field_cs_image_mobile', 'label' => 'Arkaplan Görseli (Mobil)', 'name' => 'image_mobile', 'type' => 'image', 'return_format' => 'array', 'required' => 0, 'instructions' => 'Mobil cihazlarda gösterilecek görsel (isteğe bağlı). Boş bırakılırsa, desktop görseli kullanılır. (max-width: 1440px, height: 300px)'];
    $slideSubFields[] = ['key' => 'field_cs_sub_title', 'label' => 'Alt Başlık', 'name' => 'sub_title', 'type' => 'text'];
    $slideSubFields[] = ['key' => 'field_cs_title', 'label' => 'Ana Başlık', 'name' => 'title', 'type' => 'textarea', 'rows' => 2];

    // Add translation fields for each text-based sub-field
    foreach ($translationLanguages as $langCode => $langName) {
      $slideSubFields[] = ['key' => 'field_cs_sub_title_' . $langCode, 'label' => 'Alt Başlık (' . $langName . ')', 'name' => 'sub_title_' . $langCode, 'type' => 'text'];
      $slideSubFields[] = ['key' => 'field_cs_title_' . $langCode, 'label' => 'Ana Başlık (' . $langName . ')', 'name' => 'title_' . $langCode, 'type' => 'textarea', 'rows' => 2];
    }

    // --- Main layout definition ---
    return [
      'key' => 'layout_cta_slider_section',
      'name' => 'cta_slider_section',
      'label' => 'CTA Slider',
      'display' => 'block',
      'sub_fields' => [
        [
          'key' => 'field_cs_slides',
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
