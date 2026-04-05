<?php

namespace App\Features\PageContentACF\FlexibleContentLayouts\Layouts;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

class FullWidthImage
{
  /**
   * Get the ACF layout fields for the Full Width Image section.
   */
  public static function getLayoutFields(array $languageData): array
  {
    $mainSubFields = [];

    // --- Image Fields ---
    $mainSubFields[] = [
      'key' => 'field_fwi_image_desktop',
      'label' => 'Görsel (Desktop)',
      'name' => 'image_desktop',
      'type' => 'image',
      'return_format' => 'array',
      'required' => 1,
      'instructions' => 'Geniş ekranlar için 21:9 oranında görsel (Örn: 1920x820px).'
    ];

    $mainSubFields[] = [
      'key' => 'field_fwi_image_mobile',
      'label' => 'Görsel (Mobil)',
      'name' => 'image_mobile',
      'type' => 'image',
      'return_format' => 'array',
      'required' => 0,
      'instructions' => 'Mobil cihazlar için özel görsel (İsteğe bağlı, kare veya dikey olabilir).'
    ];

    // --- Content Fields ---
    $mainSubFields[] = [
      'key' => 'field_fwi_button',
      'label' => 'Buton',
      'name' => 'button',
      'type' => 'link',
      'instructions' => 'Görselin altında ortalanmış buton.',
      'required' => 0, // Optional
    ];

    return [
      'key' => 'layout_full_width_image_section',
      'name' => 'full_width_image_section',
      'label' => 'Tam Genişlik Görsel (21:9)',
      'display' => 'block',
      'sub_fields' => $mainSubFields,
    ];
  }
}
