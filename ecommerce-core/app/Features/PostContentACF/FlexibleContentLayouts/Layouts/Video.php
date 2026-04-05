<?php

namespace App\Features\PostContentACF\FlexibleContentLayouts\Layouts;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

class Video
{
  /**
   * Get the ACF layout fields for the Video section.
   */
  public static function getLayoutFields(array $languageData): array
  {
    return [
      'key' => 'layout_post_video',
      'name' => 'post_video',
      'label' => 'Video',
      'display' => 'block',
      'sub_fields' => [
        [
          'key' => 'field_pc_video_url',
          'label' => 'Video URL',
          'name' => 'video_url',
          'type' => 'oembed',
          'instructions' => 'YouTube veya Vimeo video bağlantısını yapıştırın.',
          'required' => 1,
        ],
        [
          'key' => 'field_pc_video_poster',
          'label' => 'Video Kapak Görseli (Poster)',
          'name' => 'poster_image',
          'type' => 'image',
          'instructions' => 'Video yüklenmeden önce gösterilecek özel bir görsel. (İsteğe bağlı)',
          'return_format' => 'array',
          'preview_size' => 'medium',
          'library' => 'all',
        ],
      ],
    ];
  }
}
