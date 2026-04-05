<?php

namespace App\Features\ProductTaxonomy\Tag\TagTranslations\Admin;

use App\Shared\Lang\LanguageManager\LanguageManagerInterface;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Handles ACF field registration for tag translations.
 * This service is instantiated by the DI container.
 */
class TagTranslationsAdminService
{
  private LanguageManagerInterface $languageManager;

  /**
   * Constructor.
   * Injects the LanguageManager and registers the ACF initialization hook.
   *
   * @param LanguageManagerInterface $languageManager The language management service.
   */
  public function __construct(LanguageManagerInterface $languageManager)
  {
    $this->languageManager = $languageManager;
    add_action('acf/init', [$this, 'registerTagTranslationFields'], 20);
  }

  /**
   * Registers the ACF field group for tag translations.
   */
  public function registerTagTranslationFields(): void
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
      $fields[] = ['key' => 'tab_tag_translations_' . $lang, 'label' => $languageName . ' Translations', 'type' => 'tab', 'placement' => 'top'];
      $fields[] = ['key' => 'field_tag_section_name_' . $lang, 'label' => 'Name Section', 'type' => 'message', 'message' => '<h3 style="padding:10px 15px; background-color:#f1f1f1; border-left:4px solid #0073aa; margin-bottom:15px;">Name</h3>', 'esc_html' => 0];
      $fields[] = ['key' => 'field_tag_name_' . $lang, 'label' => 'Name (' . $languageName . ')', 'name' => 'name_' . $lang, 'type' => 'text', 'instructions' => 'Enter the ' . $languageName . ' name for this tag.'];
      $fields[] = ['key' => 'field_tag_section_description_' . $lang, 'label' => 'Description Section', 'type' => 'message', 'message' => '<h3 style="padding:10px 15px; background-color:#f1f1f1; border-left:4px solid #0073aa; margin-bottom:15px; margin-top:25px;">Description</h3>', 'esc_html' => 0];
      $fields[] = ['key' => 'field_tag_description_' . $lang, 'label' => 'Description (' . $languageName . ')', 'name' => 'description_' . $lang, 'type' => 'wysiwyg', 'instructions' => 'Enter the ' . $languageName . ' description for this tag.', 'tabs' => 'all', 'toolbar' => 'basic', 'media_upload' => 0];
    }

    acf_add_local_field_group([
      'key' => 'group_tag_translations',
      'title' => 'Tag Translations',
      'fields' => $fields,
      'location' => [[['param' => 'taxonomy', 'operator' => '==', 'value' => 'product_tag']]],
      'menu_order' => 10,
      'position' => 'normal',
      'style' => 'default',
      'label_placement' => 'top',
      'instruction_placement' => 'label',
      'active' => true,
      'description' => 'Enter the translations for this tag in various languages.',
    ]);
  }
}
