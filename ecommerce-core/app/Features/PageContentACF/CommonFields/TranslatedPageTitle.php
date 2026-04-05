<?php

namespace App\Features\PageContentACF\CommonFields;

use App\Shared\Lang\LanguageManager\LanguageManagerInterface;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Handles ACF Field registration for translated page titles.
 * This service is instantiated by the DI container and its constructor
 * registers the necessary hooks.
 */
class TranslatedPageTitle
{
  /**
   * @var LanguageManagerInterface
   */
  private LanguageManagerInterface $languageManager;

  /**
   * Constructor.
   * Injects dependencies and hooks the ACF registration method.
   *
   * @param LanguageManagerInterface $languageManager The language management service.
   */
  public function __construct(LanguageManagerInterface $languageManager)
  {
    $this->languageManager = $languageManager;
    add_action('acf/init', [$this, 'registerTranslatedPageTitleFields']);
  }

  /**
   * Registers the ACF field group for translated page titles.
   */
  public function registerTranslatedPageTitleFields(): void
  {
    if (!function_exists('acf_add_local_field_group') || !$this->languageManager->isActive()) {
      return;
    }

    $translationLanguages = $this->languageManager->getTranslationLanguageCodes();

    if (empty($translationLanguages)) {
      return; // No translation languages configured.
    }

    $fields = [];
    foreach ($translationLanguages as $lang_code) {
      $lang_name = $this->languageManager->getLanguageName($lang_code);
      $fields[] = [
        'key' => 'field_page_title_' . $lang_code,
        'label' => 'Sayfa Başlığı (' . $lang_name . ')',
        'name' => 'page_title_' . $lang_code,
        'type' => 'text',
        'instructions' => $lang_name . ' dil sürümü için sayfa başlığını girin.',
        'required' => 0,
      ];
    }

    acf_add_local_field_group([
      'key' => 'group_translated_page_titles',
      'title' => 'Çevrilmiş Sayfa Başlıkları',
      'fields' => $fields,
      'location' => [
        [
          ['param' => 'post_type', 'operator' => '==', 'value' => 'page'],
        ],
      ],
      'menu_order' => 0,
      'position' => 'acf_after_title',
      'style' => 'default',
      'label_placement' => 'top',
      'instruction_placement' => 'label',
      'hide_on_screen' => '',
      'active' => true,
      'description' => 'Farklı dillerdeki sayfa başlıkları için alanlar sağlar.',
    ]);
  }
}
