<?php

namespace App\Features\PageContentACF\FlexibleContentLayouts\Layouts;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

class FeatureList
{
  /**
   * Get the ACF layout fields for the Feature List (Trust Badges) section.
   */
  public static function getLayoutFields(array $languageData): array
  {
    $translationLanguages = $languageData['translations'];

    // Define sub-fields for the repeater
    $subFields = [
      [
        'key' => 'field_fl_icon',
        'label' => 'İkon',
        'name' => 'icon_name',
        'type' => 'select',
        'instructions' => 'Görüntülenecek SVG ikonunu seçin.',
        'choices' => [
          'truck' => 'Teslimat (Çizgisel)',
          'arrow-path' => 'İade (Çizgisel)',
          'building-storefront' => 'Mağaza (Çizgisel)',
          'headset' => 'Müşteri Hizmetleri (Çizgisel)',
          'whatsapp-filled' => 'WhatsApp (Dolu)',
          'credit-card-security' => 'Güvenli Ödeme (Dolu)',
        ],
        'default_value' => 'truck',
        'ui' => 1,
      ],
      [
        'key' => 'field_fl_title',
        'label' => 'Başlık',
        'name' => 'title',
        'type' => 'text',
        'required' => 1,
      ],
      [
        'key' => 'field_fl_sub_title',
        'label' => 'Alt Başlık',
        'name' => 'sub_title',
        'type' => 'text',
        'required' => 1,
      ]
    ];

    // Add Translation fields for each item
    foreach ($translationLanguages as $langCode => $langName) {
      $subFields[] = ['key' => 'field_fl_title_' . $langCode, 'label' => 'Başlık (' . $langName . ')', 'name' => 'title_' . $langCode, 'type' => 'text'];
      $subFields[] = ['key' => 'field_fl_sub_title_' . $langCode, 'label' => 'Alt Başlık (' . $langName . ')', 'name' => 'sub_title_' . $langCode, 'type' => 'text'];
    }

    return [
      'key' => 'layout_feature_list_section',
      'name' => 'feature_list_section',
      'label' => 'Özellik Listesi (Trust Badges)',
      'display' => 'block',
      'sub_fields' => [
        [
          'key' => 'field_fl_items',
          'label' => 'Özellikler',
          'name' => 'features',
          'type' => 'repeater',
          'instructions' => 'En az 3, en fazla 5 özellik ekleyin.',
          'min' => 3,
          'max' => 5,
          'layout' => 'block',
          'button_label' => 'Özellik Ekle',
          'sub_fields' => $subFields,
        ],
      ],
    ];
  }
}
