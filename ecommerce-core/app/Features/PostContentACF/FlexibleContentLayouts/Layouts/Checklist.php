<?php

namespace App\Features\PostContentACF\FlexibleContentLayouts\Layouts;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

class Checklist
{
  public static function getLayoutFields(array $languageData): array
  {
    $translationLanguages = $languageData['translations'];
    $mainSubFields = [];

    // --- Content Fields ---
    $mainSubFields[] = ['key' => 'field_pc_checklist_title', 'label' => 'Başlık', 'name' => 'title', 'type' => 'text'];
    $mainSubFields[] = ['key' => 'field_pc_checklist_paragraph', 'label' => 'Paragraf', 'name' => 'paragraph', 'type' => 'wysiwyg', 'tabs' => 'visual', 'toolbar' => 'basic', 'media_upload' => 0];

    // --- Checklist Repeater ---
    $repeaterSubFields = [
      ['key' => 'field_pc_checklist_item_text', 'label' => 'Liste Öğesi Metni', 'name' => 'item_text', 'type' => 'text'],
    ];
    foreach ($translationLanguages as $langCode => $langName) {
      $repeaterSubFields[] = ['key' => 'field_pc_checklist_item_text_' . $langCode, 'label' => 'Liste Öğesi Metni (' . $langName . ')', 'name' => 'item_text_' . $langCode, 'type' => 'text'];
    }
    $mainSubFields[] = [
      'key' => 'field_pc_checklist_items',
      'label' => 'Liste Öğeleri',
      'name' => 'items',
      'type' => 'repeater',
      'layout' => 'table',
      'button_label' => 'Öğe Ekle',
      'sub_fields' => $repeaterSubFields,
    ];

    // --- Translation Fields ---
    foreach ($translationLanguages as $langCode => $langName) {
      $mainSubFields[] = ['key' => 'field_pc_checklist_title_' . $langCode, 'label' => 'Başlık (' . $langName . ')', 'name' => 'title_' . $langCode, 'type' => 'text'];
      $mainSubFields[] = ['key' => 'field_pc_checklist_paragraph_' . $langCode, 'label' => 'Paragraf (' . $langName . ')', 'name' => 'paragraph_' . $langCode, 'type' => 'wysiwyg'];
    }

    return [
      'key' => 'layout_post_checklist',
      'name' => 'post_checklist',
      'label' => 'Onay Listesi Bölümü',
      'display' => 'block',
      'sub_fields' => $mainSubFields,
    ];
  }
}
