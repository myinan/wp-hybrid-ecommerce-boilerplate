<?php

namespace App\Features\Product\StoreApiExtensions\ProductTranslations\Admin;

use App\Shared\Lang\LanguageManager\LanguageManagerInterface;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Handles ACF field registration for product translations.
 */
class ProductTranslationsAdminService
{
  private LanguageManagerInterface $languageManager;

  /**
   * Initialize the service and register ACF fields.
   * The constructor now accepts its dependency via the Interface.
   */
  public function __construct(LanguageManagerInterface $languageManager)
  {
    $this->languageManager = $languageManager;
    add_action('acf/init', [$this, 'registerAcfFields'], 20);
  }

  /**
   * Register ACF fields for product translations
   */
  public function registerAcfFields()
  {
    // Don't register fields if ACF isn't active or if multi-language is turned off.
    if (!function_exists('acf_add_local_field_group') || !$this->languageManager->isActive()) {
      return;
    }

    $fields = [];
    $translationLanguages = $this->languageManager->getTranslationLanguageCodes();

    // If there are no other languages to translate to, don't create the field group.
    if (empty($translationLanguages)) {
      return;
    }

    foreach ($translationLanguages as $lang) {
      $languageName = $this->languageManager->getLanguageName($lang);

      $fields[] = ['key' => 'tab_translations_' . $lang, 'label' => $languageName . ' Çeviriler', 'type' => 'tab', 'placement' => 'top'];
      $fields[] = ['key' => 'field_section_name_' . $lang, 'label' => 'İsim Bölümü', 'type' => 'message', 'message' => '<h3 style="padding:10px 15px; background-color:#f1f1f1; border-left:4px solid #0073aa; margin-bottom:15px;">İsim</h3>', 'esc_html' => 0];
      $fields[] = ['key' => 'field_product_name_' . $lang, 'label' => 'İsim (' . $languageName . ')', 'name' => 'name_' . $lang, 'type' => 'text', 'instructions' => 'Bu ürün için ' . $languageName . ' isimi girin'];
      $fields[] = ['key' => 'field_section_description_' . $lang, 'label' => 'Açıklama Bölümü', 'type' => 'message', 'message' => '<h3 style="padding:10px 15px; background-color:#f1f1f1; border-left:4px solid #0073aa; margin-bottom:15px; margin-top:25px;">Açıklama</h3>', 'esc_html' => 0];
      $fields[] = ['key' => 'field_product_description_' . $lang, 'label' => 'Açıklama (' . $languageName . ')', 'name' => 'description_' . $lang, 'type' => 'wysiwyg', 'instructions' => 'Bu ürün için ' . $languageName . ' açıklaması girin', 'tabs' => 'all', 'toolbar' => 'full', 'media_upload' => 1];
      $fields[] = ['key' => 'field_section_short_description_' . $lang, 'label' => 'Kısa Açıklama Bölümü', 'type' => 'message', 'message' => '<h3 style="padding:10px 15px; background-color:#f1f1f1; border-left:4px solid #0073aa; margin-bottom:15px; margin-top:25px;">Kısa Açıklama</h3>', 'esc_html' => 0];
      $fields[] = ['key' => 'field_product_short_description_' . $lang, 'label' => 'Kısa Açıklama (' . $languageName . ')', 'name' => 'short_description_' . $lang, 'type' => 'textarea', 'instructions' => 'Bu ürün için ' . $languageName . ' kısa açıklaması girin', 'rows' => 3];
    }

    acf_add_local_field_group([
      'key' => 'group_product_translations',
      'title' => 'Ürün Çevirileri',
      'fields' => $fields,
      'location' => [[['param' => 'post_type', 'operator' => '==', 'value' => 'product']]],
      'menu_order' => 20,
      'position' => 'normal',
      'style' => 'default',
      'label_placement' => 'top',
      'instruction_placement' => 'label',
      'active' => true,
      'description' => 'Bu ürün için çeşitli dil çevirilerini girin.',
    ]);
  }
}
