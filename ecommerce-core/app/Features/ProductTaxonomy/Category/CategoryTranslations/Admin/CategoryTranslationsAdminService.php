<?php

namespace App\Features\ProductTaxonomy\Category\CategoryTranslations\Admin;

use App\Shared\Lang\LanguageManager\LanguageManagerInterface;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Handles ACF field registration for category translations.
 */
class CategoryTranslationsAdminService
{
  private LanguageManagerInterface $languageManager;

  public function __construct(LanguageManagerInterface $languageManager)
  {
    $this->languageManager = $languageManager;
    add_action('acf/init', [$this, 'registerCategoryTranslationFields'], 20);
  }

  public function registerCategoryTranslationFields(): void
  {
    if (!function_exists('acf_add_local_field_group') || !$this->languageManager->isActive()) {
      return;
    }

    $fields = [];
    $translationLanguages = $this->languageManager->getTranslationLanguageCodes();

    if (empty($translationLanguages)) {
      return;
    }

    foreach ($translationLanguages as $lang) {
      $languageName = $this->languageManager->getLanguageName($lang);

      $fields[] = ['key' => 'tab_category_translations_' . $lang, 'label' => $languageName . ' Translations', 'type' => 'tab', 'placement' => 'top'];
      $fields[] = ['key' => 'field_category_section_name_' . $lang, 'label' => 'Name Section', 'type' => 'message', 'message' => '<h3 style="padding:10px 15px; background-color:#f1f1f1; border-left:4px solid #0073aa; margin-bottom:15px;">Name</h3>', 'esc_html' => 0];
      $fields[] = ['key' => 'field_category_name_' . $lang, 'label' => 'Name (' . $languageName . ')', 'name' => 'name_' . $lang, 'type' => 'text', 'instructions' => 'Enter the ' . $languageName . ' name for this category.'];
      $fields[] = ['key' => 'field_category_section_description_' . $lang, 'label' => 'Description Section', 'type' => 'message', 'message' => '<h3 style="padding:10px 15px; background-color:#f1f1f1; border-left:4px solid #0073aa; margin-bottom:15px; margin-top:25px;">Description</h3>', 'esc_html' => 0];
      $fields[] = ['key' => 'field_category_description_' . $lang, 'label' => 'Description (' . $languageName . ')', 'name' => 'description_' . $lang, 'type' => 'wysiwyg', 'instructions' => 'Enter the ' . $languageName . ' description for this category.', 'tabs' => 'all', 'toolbar' => 'basic', 'media_upload' => 0];
    }

    // Filter: Allow themes to inject extra fields into the translation group
    $fields = apply_filters('ecommerce_core_category_translation_acf_fields', $fields, $translationLanguages);

    acf_add_local_field_group([
      'key' => 'group_category_translations',
      'title' => 'Category Translations',
      'fields' => $fields,
      'location' => [[['param' => 'taxonomy', 'operator' => '==', 'value' => 'product_cat']]],
      'menu_order' => 10,
      'position' => 'normal',
      'style' => 'default',
      'label_placement' => 'top',
      'instruction_placement' => 'label',
      'active' => true,
      'description' => 'Enter the translations for this category in various languages.',
    ]);
  }
}
