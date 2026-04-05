<?php

namespace App\Features\PageContentACF\FlexibleContentLayouts\Layouts;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

class OurServices
{
  /**
   * Get the ACF layout fields for the Our Services section.
   */
  public static function getLayoutFields(array $languageData): array
  {
    $translationLanguages = $languageData['translations'];
    $mainSubFields = [];

    // --- Main Section Fields ---
    $mainSubFields[] = ['key' => 'field_os_sub_title', 'label' => 'Alt Başlık', 'name' => 'sub_title', 'type' => 'text', 'default_value' => 'Hizmetlerimiz'];
    $mainSubFields[] = ['key' => 'field_os_title', 'label' => 'Başlık', 'name' => 'title', 'type' => 'text', 'default_value' => 'Sunduğumuz Hizmetler'];
    $mainSubFields[] = ['key' => 'field_os_button_link', 'label' => 'Buton Bağlantısı', 'name' => 'button_link', 'type' => 'link'];

    // --- Service Items Repeater ---
    $serviceItemSubFields = [
      [
        'key' => 'field_os_item_service_post',
        'label' => 'Hizmet Seçimi',
        'name' => 'service_post',
        'type' => 'post_object',
        'instructions' => 'Bu kartta gösterilecek hizmeti seçin.',
        'required' => 1,
        'post_type' => ['hizmet'], // Matches CPT definition
        'allow_null' => 0,
        'multiple' => 0,
        'return_format' => 'object',
        'ui' => 1,
      ],
      [
        'key' => 'field_os_item_icon_name',
        'label' => 'İkon',
        'name' => 'icon_name',
        'type' => 'select',
        'instructions' => 'Hizmet için bir ikon seçin.',
        'choices' => [
          'massages' => 'Masaj İkonu',
          'manicure' => 'Manikür İkonu',
          'body_treatment' => 'Vücut Bakımı İkonu',
          // Add more generic service icons here
        ],
        'default_value' => 'massages',
        'ui' => 1,
        'return_format' => 'value',
      ],
    ];

    $mainSubFields[] = [
      'key' => 'field_os_service_items',
      'label' => 'Hizmet Öğeleri',
      'name' => 'service_items',
      'type' => 'repeater',
      'layout' => 'block',
      'min' => 1,
      'max' => 4,
      'button_label' => 'Hizmet Öğesi Ekle',
      'sub_fields' => $serviceItemSubFields,
    ];

    // --- Translation Fields for Main Section ---
    foreach ($translationLanguages as $langCode => $langName) {
      $mainSubFields[] = ['key' => 'field_os_sub_title_' . $langCode, 'label' => 'Alt Başlık (' . $langName . ')', 'name' => 'sub_title_' . $langCode, 'type' => 'text'];
      $mainSubFields[] = ['key' => 'field_os_title_' . $langCode, 'label' => 'Başlık (' . $langName . ')', 'name' => 'title_' . $langCode, 'type' => 'text'];
    }

    return [
      'key' => 'layout_our_services_section',
      'name' => 'our_services_section',
      'label' => 'Hizmetlerimiz Bölümü',
      'display' => 'block',
      'sub_fields' => $mainSubFields,
    ];
  }
}
