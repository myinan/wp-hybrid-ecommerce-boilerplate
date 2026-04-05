<?php

namespace App\Features\PageContentACF\FlexibleContentLayouts\Layouts;

if (!defined('ABSPATH')) {
  exit;
}

class TwinContent
{
  public static function getLayoutFields(array $languageData): array
  {
    return [
      'key' => 'layout_twin_content_section',
      'name' => 'twin_content_section',
      'label' => 'İkili Görsel İçerik',
      'display' => 'block',
      'sub_fields' => [
        // Left Column
        [
          'key' => 'field_tc_left_group',
          'label' => 'Sol İçerik',
          'name' => 'left_content',
          'type' => 'group',
          'layout' => 'block',
          'sub_fields' => [
            ['key' => 'field_tc_left_image', 'label' => 'Görsel', 'name' => 'image', 'type' => 'image', 'return_format' => 'array', 'required' => 1],
            ['key' => 'field_tc_left_link', 'label' => 'Bağlantı', 'name' => 'link', 'type' => 'link', 'required' => 1],
          ],
          'wrapper' => ['width' => '50'],
        ],
        // Right Column
        [
          'key' => 'field_tc_right_group',
          'label' => 'Sağ İçerik',
          'name' => 'right_content',
          'type' => 'group',
          'layout' => 'block',
          'sub_fields' => [
            ['key' => 'field_tc_right_image', 'label' => 'Görsel', 'name' => 'image', 'type' => 'image', 'return_format' => 'array', 'required' => 1],
            ['key' => 'field_tc_right_link', 'label' => 'Bağlantı', 'name' => 'link', 'type' => 'link', 'required' => 1],
          ],
          'wrapper' => ['width' => '50'],
        ],
      ],
    ];
  }
}
