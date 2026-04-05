<?php

namespace App\Features\PostContentACF\FlexibleContentLayouts\Layouts;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

class Gallery
{
  /**
   * Get the ACF layout fields for the Gallery section.
   */
  public static function getLayoutFields(array $languageData): array
  {
    return [
      'key' => 'layout_post_gallery',
      'name' => 'post_gallery',
      'label' => 'Galeri (Slider)',
      'display' => 'block',
      'sub_fields' => [
        [
          'key' => 'field_pc_gallery_images',
          'label' => 'Galeri Görselleri',
          'name' => 'gallery_images',
          'type' => 'gallery',
          'instructions' => 'Slider olarak gösterilecek görselleri seçin.',
          'required' => 1,
          'return_format' => 'array',
          'preview_size' => 'medium',
          'insert' => 'append',
          'library' => 'all',
          'min' => 2, // Require at least 2 images for a slider
        ],
      ],
    ];
  }
}
