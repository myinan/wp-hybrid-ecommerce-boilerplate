<?php

namespace App\Features\PageContentACF\FlexibleContentLayouts\Layouts;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

class OurBlog
{
  /**
   * Get the ACF layout fields for the Our Blog section.
   */
  public static function getLayoutFields(array $languageData): array
  {
    $translationLanguages = $languageData['translations'];
    $mainSubFields = [];

    // --- Content Fields ---
    $mainSubFields[] = ['key' => 'field_ob_sub_title', 'label' => 'Alt Başlık', 'name' => 'sub_title', 'type' => 'text'];
    $mainSubFields[] = ['key' => 'field_ob_title', 'label' => 'Ana Başlık', 'name' => 'title', 'type' => 'text'];
    $mainSubFields[] = ['key' => 'field_ob_button', 'label' => 'Tümünü Gör Butonu', 'name' => 'button', 'type' => 'link', 'instructions' => 'Tüm yazıları görüntülemek için bir bağlantı ekleyin (örneğin, blog sayfanıza).'];
    $mainSubFields[] = [
      'key' => 'field_ob_post_count',
      'label' => 'Gösterilecek Yazı Sayısı',
      'name' => 'post_count',
      'type' => 'number',
      'instructions' => 'Bu bölümde gösterilecek en son yazı sayısını belirtin.',
      'default_value' => 3,
      'min' => 1,
      'max' => 6,
    ];


    // --- Translation Fields ---
    foreach ($translationLanguages as $langCode => $langName) {
      $mainSubFields[] = ['key' => 'field_ob_sub_title_' . $langCode, 'label' => 'Alt Başlık (' . $langName . ')', 'name' => 'sub_title_' . $langCode, 'type' => 'text'];
      $mainSubFields[] = ['key' => 'field_ob_title_' . $langCode, 'label' => 'Ana Başlık (' . $langName . ')', 'name' => 'title_' . $langCode, 'type' => 'text'];
    }

    return [
      'key' => 'layout_our_blog_section',
      'name' => 'our_blog_section',
      'label' => 'Blog Yazıları Bölümü',
      'display' => 'block',
      'sub_fields' => $mainSubFields,
    ];
  }
}
