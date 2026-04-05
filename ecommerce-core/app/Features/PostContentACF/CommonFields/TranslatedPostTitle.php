<?php

namespace App\Features\PostContentACF\CommonFields;

use App\Shared\Lang\LanguageManager\LanguageManagerInterface;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Handles ACF Field registration for translated titles on Posts and CPTs.
 */
class TranslatedPostTitle
{
  private LanguageManagerInterface $languageManager;

  public function __construct(LanguageManagerInterface $languageManager)
  {
    $this->languageManager = $languageManager;
    add_action('acf/init', [$this, 'registerTranslatedPostTitleFields']);
  }

  public function registerTranslatedPostTitleFields(): void
  {
    if (!function_exists('acf_add_local_field_group') || !$this->languageManager->isActive()) {
      return;
    }

    $translationLanguages = $this->languageManager->getTranslationLanguageCodes();
    if (empty($translationLanguages)) {
      return;
    }

    $fields = [];
    foreach ($translationLanguages as $lang_code) {
      $lang_name = $this->languageManager->getLanguageName($lang_code);
      $fields[] = [
        'key' => 'field_cpt_title_' . $lang_code,
        'label' => 'Başlık (' . $lang_name . ')',
        'name' => 'page_title_' . $lang_code, // Keep field name for consistency
        'type' => 'text',
        'instructions' => $lang_name . ' dil sürümü için başlığı girin.',
        'required' => 0,
      ];
    }

    acf_add_local_field_group([
      'key' => 'group_translated_cpt_titles',
      'title' => 'Çevrilmiş Başlıklar (Yazı)',
      'fields' => $fields,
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
      'menu_order' => 0,
      'position' => 'acf_after_title',
      'style' => 'default',
      'label_placement' => 'top',
      'instruction_placement' => 'label',
      'hide_on_screen' => '',
      'active' => true,
      'description' => 'Yazılar ve özel yazı türleri için çevrilmiş başlık alanları.',
    ]);
  }
}
