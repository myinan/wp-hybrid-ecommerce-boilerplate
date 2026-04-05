<?php

namespace App\Features\PostContentACF\FlexibleContentLayouts;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Registers ACF Flexible Content field groups.
 * This class acts as a generic adapter to the Advanced Custom Fields plugin.
 */
class AcfFieldGroupRegistrar
{
  /**
   * Registers a Flexible Content field group using a provided array of layouts and location rules.
   *
   * @param string $groupKey A unique key for the field group.
   * @param string $groupTitle The title for the field group shown in the editor.
   * @param array $layouts The pre-formatted array of ACF layout definitions.
   * @param array $locationRules The ACF location rules array.
   * @param string $fieldName The name for the flexible content field itself (e.g., 'page_content_sections').
   */
  public function register(string $groupKey, string $groupTitle, array $layouts, array $locationRules, string $fieldName): void
  {
    add_action('acf/init', function () use ($groupKey, $groupTitle, $layouts, $locationRules, $fieldName) {
      if (!function_exists('acf_add_local_field_group') || empty($layouts)) {
        return;
      }

      acf_add_local_field_group([
        'key' => $groupKey,
        'title' => $groupTitle,
        'fields' => [
          [
            'key' => 'field_' . str_replace('-', '_', sanitize_title($groupKey)),
            'label' => 'Content Sections',
            'name' => $fieldName,
            'type' => 'flexible_content',
            'instructions' => 'Add, edit, and arrange content sections.',
            'button_label' => 'Add Section',
            'layouts' => $layouts,
          ],
        ],
        'location' => $locationRules,
        'menu_order' => 0,
        'position' => 'acf_after_title',
        'style' => 'seamless',
        'hide_on_screen' => ['the_content'],
        'active' => true,
        'description' => 'Manages flexible content sections.',
      ]);
    });
  }
}
