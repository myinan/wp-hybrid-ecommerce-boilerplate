<?php

namespace App\Features\PageContentACF\FlexibleContentLayouts\Layouts;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

class CatalogueForm
{
  /**
   * Get the ACF layout fields for the Catalogue Form section.
   * 
   * @param array $languageData An array containing language information.
   * @return array The ACF layout field group definition.
   */
  public static function getLayoutFields(array $languageData): array
  {
    $mainSubFields = [];

    // --- Image Field ---
    $mainSubFields[] = [
      'key' => 'field_cf_image',
      'label' => 'Görsel',
      'name' => 'image',
      'type' => 'image',
      'return_format' => 'array',
      'preview_size' => 'medium',
      'library' => 'all',
      'required' => 1,
      'instructions' => 'Masaüstü görünümünde formun solunda yer alacak görsel. (Mobil cihazlarda gizlenir).',
    ];

    return [
      'key' => 'layout_catalogue_form_section',
      'name' => 'catalogue_form_section',
      'label' => 'Katalog Talep Formu',
      'display' => 'block',
      'sub_fields' => $mainSubFields,
    ];
  }
}
