<?php

namespace App\Features\PostContentACF\FlexibleContentLayouts\Layouts;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

class SingleImage
{
  public static function getLayoutFields(array $languageData): array
  {
    return [
      'key' => 'layout_post_single_image',
      'name' => 'post_single_image',
      'label' => 'Tek Görsel',
      'display' => 'block',
      'sub_fields' => [
        [
          'key' => 'field_pc_single_image_file',
          'label' => 'Görsel',
          'name' => 'image',
          'type' => 'image',
          'instructions' => 'Tam genişlikte gösterilecek bir görsel yükleyin.',
          'required' => 1,
          'return_format' => 'array',
        ],
      ],
    ];
  }
}
