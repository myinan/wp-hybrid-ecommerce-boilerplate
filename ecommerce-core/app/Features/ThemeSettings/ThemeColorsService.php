<?php

namespace App\Features\ThemeSettings;

if (!defined('ABSPATH')) {
  exit;
}

/**
 * Handles Dynamic Theme Colors via ACF.
 * - Provides organized field definitions to GeneralSettingsFieldsService.
 * - Outputs CSS variables to the bottom of wp_head for maximum priority.
 * - Handles "Reset to Defaults" logic.
 */
class ThemeColorsService
{
  /**
   * Definition of the customizable Brand and Footer colors.
   * Maps: ACF Field Name suffix => [CSS Variable, Default Hex, Label]
   */
  private const DEFAULT_COLORS = [
    // --- Brand: Primary ---
    'primary' => ['--color-primary', '#00b237', 'Primary Color'],
    'primary_interactive' => ['--color-primary-interactive', '#00962e', 'Primary Hover'],
    'on_primary' => ['--color-on-primary', '#ffffff', 'Text on Primary'],
    'on_primary_interactive' => ['--color-on-primary-interactive', '#ffffff', 'Text on Primary Hover'],

    // --- Brand: Secondary ---
    'secondary' => ['--color-secondary', '#0f172a', 'Secondary Color'],
    'secondary_interactive' => ['--color-secondary-interactive', '#1e293b', 'Secondary Hover'],
    'on_secondary' => ['--color-on-secondary', '#f1f5f9', 'Text on Secondary'],
    'on_secondary_interactive' => ['--color-on-secondary-interactive', '#ffffff', 'Text on Secondary Hover'],

    // --- Footer ---
    'footer_background' => ['--color-footer-background', '#0f172a', 'Footer Background'],
    'footer_text_heading' => ['--color-footer-text-heading', '#ffffff', 'Footer Headings'],
    'footer_text_primary' => ['--color-footer-text-primary', '#94a3b8', 'Footer Text'],
    'footer_link_interactive' => ['--color-footer-link-interactive', '#ffffff', 'Footer Links Hover'],
  ];

  public function __construct()
  {
    // 1. Output CSS Variables to Frontend
    add_action('wp_head', [$this, 'outputCssVariables'], 100);

    // 2. Handle Reset Logic
    add_action('acf/save_post', [$this, 'handleResetLogic'], 20);
  }

  /**
   * Retrieves the color definitions, allowing theme overrides.
   */
  public function getColorDefinitions(): array
  {
    return apply_filters('ecommerce_core_theme_color_definitions', self::DEFAULT_COLORS);
  }

  /**
   * Returns the array of ACF fields organized by sections.
   */
  public function getFields(): array
  {
    $fields = [];
    $colors = $this->getColorDefinitions();

    // 1. The Tab
    $fields[] = [
      'key' => 'tab_theme_colors',
      'label' => 'Renk Ayarları',
      'type' => 'tab',
      'placement' => 'top',
    ];

    // 2. Reset Control
    $fields[] = [
      'key' => 'field_theme_colors_reset',
      'label' => 'Renkleri Sıfırla',
      'name' => 'theme_colors_reset',
      'type' => 'true_false',
      'message' => 'Tüm renkleri varsayılan değerlerine döndür',
      'instructions' => 'Bu kutuyu işaretleyip ayarları kaydettiğinizde, Marka ve Footer renkleri temanın orijinal kodundaki değerlere geri döner.',
      'ui' => 1,
    ];

    // 3. Dynamic Section Generation
    // We group by prefix for visual organization if possible, but for simplicity
    // we will output all filterable colors. Ideally, the filter should maintain structure.

    $fields[] = [
      'key' => 'msg_colors_dynamic_header',
      'label' => '',
      'type' => 'message',
      'message' => '<hr /><h3 style="margin:0;">Tema Renkleri</h3>',
    ];

    foreach ($colors as $suffix => $config) {
      $fields[] = $this->createColorField($suffix, $config, '50');
    }

    return $fields;
  }

  /**
   * Helper to create a standardized color picker field array.
   */
  private function createColorField(string $suffix, array $config, string $width): array
  {
    return [
      'key' => 'field_theme_color_' . $suffix,
      'label' => $config[2],
      'name' => 'theme_color_' . $suffix,
      'type' => 'color_picker',
      'default_value' => $config[1],
      'wrapper' => ['width' => $width],
    ];
  }

  /**
   * Checks if the reset checkbox is ticked. If so, restores defaults.
   */
  public function handleResetLogic($postId = 'options'): void
  {
    if ($postId !== 'options' && $postId !== 'option') {
      return;
    }

    if (get_field('theme_colors_reset', 'option')) {
      $colors = $this->getColorDefinitions();

      foreach ($colors as $suffix => $config) {
        $fieldName = 'theme_color_' . $suffix;
        update_field($fieldName, $config[1], 'option');
      }
      update_field('theme_colors_reset', 0, 'option');
    }
  }

  /**
   * Generates the :root CSS block and prints it in the head.
   */
  public function outputCssVariables(): void
  {
    if (!function_exists('get_field')) {
      return;
    }

    $cssLines = [];
    $colors = $this->getColorDefinitions();

    foreach ($colors as $suffix => $config) {
      $cssVarName = $config[0];
      $fieldName = 'theme_color_' . $suffix;

      $value = get_field($fieldName, 'option');

      if (!empty($value)) {
        $cssLines[] = "  {$cssVarName}: {$value} !important;";
      }
    }

    if (!empty($cssLines)) {
      echo "<style id='theme-dynamic-colors'>\n:root {\n" . implode("\n", $cssLines) . "\n}\n</style>\n";
    }
  }
}
