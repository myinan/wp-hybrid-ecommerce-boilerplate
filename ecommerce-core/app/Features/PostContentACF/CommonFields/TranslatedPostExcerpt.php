<?php

namespace App\Features\PostContentACF\CommonFields;

use App\Shared\Lang\LanguageManager\LanguageManagerInterface;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Handles ACF Field registration for translated excerpts on Posts and CPTs.
 */
class TranslatedPostExcerpt
{
  private LanguageManagerInterface $languageManager;

  public function __construct(LanguageManagerInterface $languageManager)
  {
    $this->languageManager = $languageManager;
    add_action('acf/init', [$this, 'registerTranslatedExcerptFields']);
  }

  public function registerTranslatedExcerptFields(): void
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
        'key' => 'field_post_excerpt_' . $lang_code,
        'label' => 'Özet (' . $lang_name . ')',
        'name' => 'post_excerpt_' . $lang_code,
        'type' => 'textarea',
        'instructions' => $lang_name . ' dil sürümü için özeti girin.',
        'required' => 0,
        'rows' => 4,
      ];
    }

    acf_add_local_field_group([
      'key' => 'group_translated_post_excerpts',
      'title' => 'Çevrilmiş Özetler',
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
      'menu_order' => 6, // Place it after the banner image in the sidebar
      'position' => 'side',
      'style' => 'default',
      'label_placement' => 'top',
      'instruction_placement' => 'label',
      'hide_on_screen' => '', // Don't hide the default excerpt box
      'active' => true,
      'description' => 'Yazılar ve özel yazı türleri için çevrilmiş özet alanları.',
    ]);
  }
}
