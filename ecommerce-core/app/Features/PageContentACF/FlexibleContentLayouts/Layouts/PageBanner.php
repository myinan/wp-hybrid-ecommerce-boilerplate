<?php

namespace App\Features\PageContentACF\FlexibleContentLayouts\Layouts;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

class PageBanner
{
  /**
   * Get the ACF layout fields for the Page Banner section.
   */
  public static function getLayoutFields(array $languageData): array
  {
    // The title and subtitle fields have been removed.
    $mainSubFields = [
      [
        'key' => 'field_pb_background_image',
        'label' => 'Arkaplan Görseli (Desktop)',
        'name' => 'background_image',
        'type' => 'image',
        'return_format' => 'array',
        'required' => 1,
        'instructions' => 'Geniş ekranlarda gösterilecek ana görsel. (width: 100%, height: 300px)'
      ],
      [
        'key' => 'field_pb_background_image_mobile',
        'label' => 'Arkaplan Görseli (Mobil)',
        'name' => 'background_image_mobile',
        'type' => 'image',
        'return_format' => 'array',
        'required' => 0,
        'instructions' => 'Mobil cihazlarda gösterilecek görsel (isteğe bağlı). Boş bırakılırsa, desktop görseli kullanılır. (width: 100%, height: 225px)'
      ]
    ];

    return [
      'key' => 'layout_page_banner_section',
      'name' => 'page_banner_section',
      'label' => 'Sayfa Banner',
      'display' => 'block',
      'sub_fields' => $mainSubFields,
    ];
  }
}
