<?php

namespace App\Features\PageContentACF\FlexibleContentLayouts\Layouts;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

class ArticleWSlider
{
  public static function getLayoutFields(array $languageData): array
  {
    $translationLanguages = $languageData['translations'];
    $mainSubFields = [];

    // --- Configuration Fields ---
    $mainSubFields[] = [
      'key' => 'field_aws_media_position',
      'label' => 'Slider Pozisyonu',
      'name' => 'media_position',
      'type' => 'select',
      'choices' => [
        'left' => 'Sol',
        'right' => 'Sağ',
      ],
      'default_value' => 'left',
      'ui' => 1,
      'return_format' => 'value',
      'wrapper' => ['width' => '50'],
    ];

    // --- Slider Images Repeater ---
    $mainSubFields[] = [
      'key' => 'field_aws_slides',
      'label' => 'Slider Görselleri',
      'name' => 'slides',
      'type' => 'repeater',
      'layout' => 'table',
      'min' => 1,
      'button_label' => 'Görsel Ekle',
      'sub_fields' => [
        [
          'key' => 'field_aws_slide_image',
          'label' => 'Görsel',
          'name' => 'image',
          'type' => 'image',
          'return_format' => 'array',
          'preview_size' => 'thumbnail',
          'library' => 'all',
          'required' => 1,
        ]
      ]
    ];

    // --- Text Content Fields ---
    $mainSubFields[] = ['key' => 'field_aws_sub_title', 'label' => 'Alt Başlık', 'name' => 'sub_title', 'type' => 'text'];
    $mainSubFields[] = ['key' => 'field_aws_title', 'label' => 'Ana Başlık', 'name' => 'title', 'type' => 'text'];

    $mainSubFields[] = [
      'key' => 'field_aws_content',
      'label' => 'İçerik',
      'name' => 'content',
      'type' => 'wysiwyg',
      'tabs' => 'all',
      'toolbar' => 'basic',
      'media_upload' => 0
    ];

    // --- Translation Fields ---
    foreach ($translationLanguages as $langCode => $langName) {
      $mainSubFields[] = ['key' => 'field_aws_sub_title_' . $langCode, 'label' => 'Alt Başlık (' . $langName . ')', 'name' => 'sub_title_' . $langCode, 'type' => 'text'];
      $mainSubFields[] = ['key' => 'field_aws_title_' . $langCode, 'label' => 'Ana Başlık (' . $langName . ')', 'name' => 'title_' . $langCode, 'type' => 'text'];
      $mainSubFields[] = [
        'key' => 'field_aws_content_' . $langCode,
        'label' => 'İçerik (' . $langName . ')',
        'name' => 'content_' . $langCode,
        'type' => 'wysiwyg',
        'tabs' => 'all',
        'toolbar' => 'basic',
        'media_upload' => 0
      ];
    }

    return [
      'key' => 'layout_article_w_slider_section',
      'name' => 'article_w_slider_section',
      'label' => 'Makale & Slider (Metin + Galeri)',
      'display' => 'block',
      'sub_fields' => $mainSubFields,
    ];
  }
}
