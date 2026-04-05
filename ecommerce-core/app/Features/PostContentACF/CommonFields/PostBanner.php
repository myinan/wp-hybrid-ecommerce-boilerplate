<?php

namespace App\Features\PostContentACF\CommonFields;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Handles ACF Field registration for the Post Banner image.
 */
class PostBanner
{
  public function __construct()
  {
    add_action('acf/init', [$this, 'registerPostBannerFields']);
  }

  public function registerPostBannerFields(): void
  {
    if (!function_exists('acf_add_local_field_group')) {
      return;
    }

    acf_add_local_field_group([
      'key' => 'group_post_banner_image',
      'title' => 'Yazı Banner Ayarları',
      'fields' => [
        [
          'key' => 'field_post_banner_image',
          'label' => 'Banner Görseli',
          'name' => 'post_banner_image',
          'type' => 'image',
          'instructions' => 'Bu yazı veya hizmet için bir banner görseli yükleyin. Boş bırakılırsa, varsayılan bir görsel kullanılabilir.',
          'return_format' => 'url',
          'preview_size' => 'medium',
          'library' => 'all',
        ],
      ],
      'location' => [
        [
          ['param' => 'post_type', 'operator' => '==', 'value' => 'post'],
        ],
        [
          ['param' => 'post_type', 'operator' => '==', 'value' => 'hizmet'],
        ],
        [
          ['param' => 'post_type', 'operator' => '==', 'value' => 'proje'],
        ],
      ],
      'menu_order' => 5,
      'position' => 'side',
      'style' => 'default',
      'label_placement' => 'top',
      'instruction_placement' => 'label',
      'hide_on_screen' => '',
      'active' => true,
      'description' => 'Yazılar ve hizmetler için özel bir banner görseli alanı sağlar.',
    ]);
  }
}
