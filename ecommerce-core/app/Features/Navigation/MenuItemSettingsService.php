<?php

namespace App\Features\Navigation;

use App\Shared\Lang\LanguageManager\LanguageManagerInterface;

if (!defined('ABSPATH')) {
  exit;
}

/**
 * Adds custom settings (Translations, Mega Menu toggle) to WordPress Menu Items via ACF.
 */
class MenuItemSettingsService
{
  private LanguageManagerInterface $languageManager;

  public function __construct(LanguageManagerInterface $languageManager)
  {
    $this->languageManager = $languageManager;
    add_action('acf/init', [$this, 'registerMenuItemFields']);
  }

  public function registerMenuItemFields(): void
  {
    if (!function_exists('acf_add_local_field_group')) {
      return;
    }

    $fields = [];

    // 1. Mega Menu Toggle
    $fields[] = [
      'key' => 'field_enable_mega_menu',
      'label' => 'Enable Mega Menu (Products)',
      'name' => 'enable_mega_menu',
      'type' => 'true_false',
      'instructions' => 'Check this to attach the Product Mega Menu to this link.',
      'ui' => 1,
    ];

    // 2. Translations
    if ($this->languageManager->isActive()) {
      $translationLanguages = $this->languageManager->getTranslationLanguageCodes();
      foreach ($translationLanguages as $langCode) {
        $langName = $this->languageManager->getLanguageName($langCode);
        $fields[] = [
          'key' => 'field_menu_label_' . $langCode,
          'label' => 'Menu Label (' . $langName . ')',
          'name' => 'menu_label_' . $langCode,
          'type' => 'text',
          'instructions' => 'Override the navigation label for ' . $langName . '.',
          'required' => 0,
        ];
      }
    }

    // Allow theme to add custom menu item fields (e.g. "Highlight Color" or "Icon")
    $fields = apply_filters('ecommerce_core_menu_item_acf_fields', $fields, $this->languageManager);

    acf_add_local_field_group([
      'key' => 'group_menu_item_settings',
      'title' => 'Menu Item Settings',
      'fields' => $fields,
      'location' => [
        [
          ['param' => 'nav_menu_item', 'operator' => '==', 'value' => 'all'],
        ],
      ],
      'menu_order' => 0,
      'position' => 'normal',
      'style' => 'default',
      'active' => true,
    ]);
  }
}
