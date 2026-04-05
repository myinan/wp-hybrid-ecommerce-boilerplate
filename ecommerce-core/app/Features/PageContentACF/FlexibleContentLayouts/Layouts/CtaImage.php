<?php

namespace App\Features\PageContentACF\FlexibleContentLayouts\Layouts;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

class CtaImage
{
  /**
   * Get the ACF layout fields for the Call To Action (Image) section.
   */
  public static function getLayoutFields(array $languageData): array
  {
    $translationLanguages = $languageData['translations'];
    $mainSubFields = [];

    // --- Content Fields ---
    $mainSubFields[] = ['key' => 'field_cta_img_bg_desktop', 'label' => 'Arkaplan Görseli (Desktop)', 'name' => 'background_image_desktop', 'type' => 'image', 'return_format' => 'array', 'required' => 1, 'instructions' => 'Geniş ekranlarda (tablet ve üstü) gösterilecek görsel. (width: 100%, height: 400px) (Not: Parallax efekt için görselin yüksekliği 400px\'den fazla olmalıdır)'];
    $mainSubFields[] = ['key' => 'field_cta_img_bg_mobile', 'label' => 'Arkaplan Görseli (Mobil)', 'name' => 'background_image_mobile', 'type' => 'image', 'return_format' => 'array', 'required' => 0, 'instructions' => 'Mobil cihazlarda gösterilecek görsel (isteğe bağlı). Boş bırakılırsa, desktop görseli kullanılır. (width: 100%, height: 300px) (Not: Parallax efekt için görselin yüksekliği 300px\'den fazla olmalıdır)'];
    $mainSubFields[] = ['key' => 'field_cta_img_title', 'label' => 'Başlık', 'name' => 'title', 'type' => 'text', 'default_value' => 'Daha fazla bilgi için bizimle iletişime geçin.'];
    $mainSubFields[] = ['key' => 'field_cta_img_button', 'label' => 'Buton', 'name' => 'button', 'type' => 'link', 'instructions' => 'Eyleme çağrı butonu için metin ve bağlantı belirtin.'];

    // --- Translation Fields for Main Content ---
    foreach ($translationLanguages as $langCode => $langName) {
      $mainSubFields[] = ['key' => 'field_cta_img_title_' . $langCode, 'label' => 'Başlık (' . $langName . ')', 'name' => 'title_' . $langCode, 'type' => 'text'];
    }

    return [
      'key' => 'layout_cta_image_section',
      'name' => 'cta_image_section',
      'label' => 'CTA Tekil Görsel',
      'display' => 'block',
      'sub_fields' => $mainSubFields,
    ];
  }
}
