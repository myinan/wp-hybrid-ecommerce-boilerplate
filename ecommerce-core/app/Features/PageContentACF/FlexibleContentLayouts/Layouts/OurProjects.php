<?php

namespace App\Features\PageContentACF\FlexibleContentLayouts\Layouts;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

class OurProjects
{
  /**
   * Get the ACF layout fields for the Our Projects section.
   */
  public static function getLayoutFields(array $languageData): array
  {
    $translationLanguages = $languageData['translations'];
    $mainSubFields = [];

    // --- Main Section Fields ---
    $mainSubFields[] = ['key' => 'field_op_sub_title', 'label' => 'Alt Başlık', 'name' => 'sub_title', 'type' => 'text'];
    $mainSubFields[] = ['key' => 'field_op_title', 'label' => 'Ana Başlık', 'name' => 'title', 'type' => 'text'];
    $mainSubFields[] = ['key' => 'field_op_button', 'label' => 'Tümünü Gör Butonu', 'name' => 'button', 'type' => 'link', 'instructions' => 'Tüm projeleri görüntülemek için bir bağlantı ekleyin (örneğin, proje arşiv sayfanıza).'];

    // --- Project Items Repeater ---
    $projectItemSubFields = [
      [
        'key' => 'field_op_item_project_post',
        'label' => 'Proje Seçimi',
        'name' => 'project_post',
        'type' => 'post_object',
        'instructions' => 'Bu kartta gösterilecek projeyi seçin.',
        'required' => 1,
        'post_type' => ['proje'], // Filter to only show 'proje' CPT
        'allow_null' => 0,
        'multiple' => 0,
        'return_format' => 'object', // Return the full WP_Post object
        'ui' => 1,
      ],
    ];

    $mainSubFields[] = [
      'key' => 'field_op_project_items',
      'label' => 'Proje Öğeleri',
      'name' => 'project_items',
      'type' => 'repeater',
      'layout' => 'block',
      'min' => 1,
      'button_label' => 'Proje Öğesi Ekle',
      'sub_fields' => $projectItemSubFields,
    ];

    // --- Translation Fields for Main Section ---
    foreach ($translationLanguages as $langCode => $langName) {
      $mainSubFields[] = ['key' => 'field_op_sub_title_' . $langCode, 'label' => 'Alt Başlık (' . $langName . ')', 'name' => 'sub_title_' . $langCode, 'type' => 'text'];
      $mainSubFields[] = ['key' => 'field_op_title_' . $langCode, 'label' => 'Ana Başlık (' . $langName . ')', 'name' => 'title_' . $langCode, 'type' => 'text'];
    }

    return [
      'key' => 'layout_our_projects_section',
      'name' => 'our_projects_section',
      'label' => 'Projelerimiz Bölümü',
      'display' => 'block',
      'sub_fields' => $mainSubFields,
    ];
  }
}
