<?php

namespace App\Features\PageContentACF\FlexibleContentLayouts\Layouts;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

class ArticleWMedia
{
  /**
   * Get the ACF layout fields for the Article with Media section.
   */
  public static function getLayoutFields(array $languageData): array
  {
    $translationLanguages = $languageData['translations'];
    $mainSubFields = [];

    // --- Configuration Fields ---
    $mainSubFields[] = [
      'key' => 'field_awm_media_position',
      'label' => 'Medya Pozisyonu',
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

    $mainSubFields[] = [
      'key' => 'field_awm_media_type',
      'label' => 'Medya Türü',
      'name' => 'media_type',
      'type' => 'select',
      'choices' => [
        'image' => 'Görsel',
        'video' => 'Video',
      ],
      'default_value' => 'image',
      'ui' => 1,
      'return_format' => 'value',
      'wrapper' => ['width' => '50'],
    ];

    // --- Media Fields ---
    $mainSubFields[] = [
      'key' => 'field_awm_image',
      'label' => 'Görsel',
      'name' => 'image',
      'type' => 'image',
      'return_format' => 'array',
      'preview_size' => 'medium',
      'conditional_logic' => [
        [
          [
            'field' => 'field_awm_media_type',
            'operator' => '==',
            'value' => 'image',
          ]
        ]
      ],
    ];

    $mainSubFields[] = [
      'key' => 'field_awm_video_file',
      'label' => 'Video Dosyası',
      'name' => 'video_file',
      'type' => 'file',
      'return_format' => 'array', // Array enables access to URL and Mime Type
      'library' => 'all',
      'min_size' => 0,
      'max_size' => 50, // 50MB limit suggestion
      'mime_types' => 'mp4,webm',
      'instructions' => 'MP4 veya WebM formatında bir video yükleyin.',
      'conditional_logic' => [
        [
          [
            'field' => 'field_awm_media_type',
            'operator' => '==',
            'value' => 'video',
          ]
        ]
      ],
    ];

    // --- Text Content Fields ---
    $mainSubFields[] = ['key' => 'field_awm_sub_title', 'label' => 'Alt Başlık', 'name' => 'sub_title', 'type' => 'text'];
    $mainSubFields[] = ['key' => 'field_awm_title', 'label' => 'Ana Başlık', 'name' => 'title', 'type' => 'text'];

    // Using WYSIWYG for the main text content
    $mainSubFields[] = [
      'key' => 'field_awm_content',
      'label' => 'İçerik',
      'name' => 'content',
      'type' => 'wysiwyg',
      'tabs' => 'all',
      'toolbar' => 'basic',
      'media_upload' => 0
    ];

    // --- Translation Fields ---
    foreach ($translationLanguages as $langCode => $langName) {
      $mainSubFields[] = ['key' => 'field_awm_sub_title_' . $langCode, 'label' => 'Alt Başlık (' . $langName . ')', 'name' => 'sub_title_' . $langCode, 'type' => 'text'];
      $mainSubFields[] = ['key' => 'field_awm_title_' . $langCode, 'label' => 'Ana Başlık (' . $langName . ')', 'name' => 'title_' . $langCode, 'type' => 'text'];
      $mainSubFields[] = [
        'key' => 'field_awm_content_' . $langCode,
        'label' => 'İçerik (' . $langName . ')',
        'name' => 'content_' . $langCode,
        'type' => 'wysiwyg',
        'tabs' => 'all',
        'toolbar' => 'basic',
        'media_upload' => 0
      ];
    }

    return [
      'key' => 'layout_article_w_media_section',
      'name' => 'article_w_media_section',
      'label' => 'Medya & Makale (Görsel/Video + Metin)',
      'display' => 'block',
      'sub_fields' => $mainSubFields,
    ];
  }
}
