<?php

namespace App\Features\PostContentACF\FlexibleContentLayouts\Layouts;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

class ImageWithFeatures
{
  public static function getLayoutFields(array $languageData): array
  {
    $translationLanguages = $languageData['translations'];
    $mainSubFields = [];

    // --- Main Content Fields ---
    $mainSubFields[] = ['key' => 'field_pc_iwf_title', 'label' => 'Başlık', 'name' => 'title', 'type' => 'text'];
    $mainSubFields[] = ['key' => 'field_pc_iwf_paragraph', 'label' => 'Paragraf', 'name' => 'paragraph', 'type' => 'wysiwyg', 'tabs' => 'visual', 'toolbar' => 'basic', 'media_upload' => 0];
    $mainSubFields[] = ['key' => 'field_pc_iwf_image', 'label' => 'Görsel', 'name' => 'image', 'type' => 'image', 'return_format' => 'array'];

    // --- Feature 1 Fields ---
    $mainSubFields[] = ['key' => 'field_pc_iwf_feature_1_title', 'label' => 'Özellik 1 - Başlık', 'name' => 'feature_1_title', 'type' => 'text'];
    $mainSubFields[] = ['key' => 'field_pc_iwf_feature_1_text', 'label' => 'Özellik 1 - Metin', 'name' => 'feature_1_text', 'type' => 'textarea', 'rows' => 2];

    // --- Feature 2 Fields ---
    $mainSubFields[] = ['key' => 'field_pc_iwf_feature_2_title', 'label' => 'Özellik 2 - Başlık', 'name' => 'feature_2_title', 'type' => 'text'];
    $mainSubFields[] = ['key' => 'field_pc_iwf_feature_2_text', 'label' => 'Özellik 2 - Metin', 'name' => 'feature_2_text', 'type' => 'textarea', 'rows' => 2];

    // --- Feature 3 Fields ---
    $mainSubFields[] = ['key' => 'field_pc_iwf_feature_3_title', 'label' => 'Özellik 3 - Başlık', 'name' => 'feature_3_title', 'type' => 'text'];
    $mainSubFields[] = ['key' => 'field_pc_iwf_feature_3_text', 'label' => 'Özellik 3 - Metin', 'name' => 'feature_3_text', 'type' => 'textarea', 'rows' => 2];

    // --- Translation Fields ---
    foreach ($translationLanguages as $langCode => $langName) {
      // Main Content Translations
      $mainSubFields[] = ['key' => 'field_pc_iwf_title_' . $langCode, 'label' => 'Başlık (' . $langName . ')', 'name' => 'title_' . $langCode, 'type' => 'text'];
      $mainSubFields[] = ['key' => 'field_pc_iwf_paragraph_' . $langCode, 'label' => 'Paragraf (' . $langName . ')', 'name' => 'paragraph_' . $langCode, 'type' => 'wysiwyg'];
      // Feature Translations
      $mainSubFields[] = ['key' => 'field_pc_iwf_feature_1_title_' . $langCode, 'label' => 'Özellik 1 - Başlık (' . $langName . ')', 'name' => 'feature_1_title_' . $langCode, 'type' => 'text'];
      $mainSubFields[] = ['key' => 'field_pc_iwf_feature_1_text_' . $langCode, 'label' => 'Özellik 1 - Metin (' . $langName . ')', 'name' => 'feature_1_text_' . $langCode, 'type' => 'textarea', 'rows' => 2];
      $mainSubFields[] = ['key' => 'field_pc_iwf_feature_2_title_' . $langCode, 'label' => 'Özellik 2 - Başlık (' . $langName . ')', 'name' => 'feature_2_title_' . $langCode, 'type' => 'text'];
      $mainSubFields[] = ['key' => 'field_pc_iwf_feature_2_text_' . $langCode, 'label' => 'Özellik 2 - Metin (' . $langName . ')', 'name' => 'feature_2_text_' . $langCode, 'type' => 'textarea', 'rows' => 2];
      $mainSubFields[] = ['key' => 'field_pc_iwf_feature_3_title_' . $langCode, 'label' => 'Özellik 3 - Başlık (' . $langName . ')', 'name' => 'feature_3_title_' . $langCode, 'type' => 'text'];
      $mainSubFields[] = ['key' => 'field_pc_iwf_feature_3_text_' . $langCode, 'label' => 'Özellik 3 - Metin (' . $langName . ')', 'name' => 'feature_3_text_' . $langCode, 'type' => 'textarea', 'rows' => 2];
    }

    return [
      'key' => 'layout_post_image_with_features',
      'name' => 'post_image_with_features',
      'label' => 'Görsel ve Özellikler Listesi',
      'display' => 'block',
      'sub_fields' => $mainSubFields,
    ];
  }
}
