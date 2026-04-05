<?php

namespace App\Features\PageContentACF\FlexibleContentLayouts\Layouts;

if (!defined('ABSPATH')) {
  exit;
}

class ImgWContent
{
  /**
   * Get the ACF layout fields for the Image with Content section.
   */
  public static function getLayoutFields(array $languageData): array
  {
    $translationLanguages = $languageData['translations'];
    $mainSubFields = [];

    // --- Configuration Fields ---
    $mainSubFields[] = [
      'key' => 'field_iwc_image_position',
      'label' => 'Görsel Pozisyonu',
      'name' => 'image_position',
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

    // --- Content Fields ---
    $mainSubFields[] = ['key' => 'field_iwc_image', 'label' => 'Görsel', 'name' => 'image', 'type' => 'image', 'return_format' => 'array', 'required' => 1];
    $mainSubFields[] = ['key' => 'field_iwc_sub_title', 'label' => 'Alt Başlık', 'name' => 'sub_title', 'type' => 'text', 'instructions' => 'Başlığın üzerinde görünecek küçük vurgu metni.'];
    $mainSubFields[] = ['key' => 'field_iwc_title', 'label' => 'Ana Başlık', 'name' => 'title', 'type' => 'text', 'required' => 1];
    $mainSubFields[] = ['key' => 'field_iwc_content', 'label' => 'İçerik Metni', 'name' => 'content', 'type' => 'textarea', 'rows' => 3];
    $mainSubFields[] = ['key' => 'field_iwc_button', 'label' => 'Buton', 'name' => 'button', 'type' => 'link'];

    // --- Translation Fields ---
    foreach ($translationLanguages as $langCode => $langName) {
      $mainSubFields[] = ['key' => 'field_iwc_sub_title_' . $langCode, 'label' => 'Alt Başlık (' . $langName . ')', 'name' => 'sub_title_' . $langCode, 'type' => 'text'];
      $mainSubFields[] = ['key' => 'field_iwc_title_' . $langCode, 'label' => 'Ana Başlık (' . $langName . ')', 'name' => 'title_' . $langCode, 'type' => 'text'];
      $mainSubFields[] = ['key' => 'field_iwc_content_' . $langCode, 'label' => 'İçerik Metni (' . $langName . ')', 'name' => 'content_' . $langCode, 'type' => 'textarea', 'rows' => 3];
    }

    return [
      'key' => 'layout_img_w_content_section',
      'name' => 'img_w_content_section',
      'label' => 'Görsel + Metin Yan Yana',
      'display' => 'block',
      'sub_fields' => $mainSubFields,
    ];
  }
}
