<?php

namespace App\Features\ProductTaxonomy\Category\CategoryGallery;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Handles the registration of the Category Showcase Items ACF field.
 * Restricts visibility strictly to Top-Level categories via custom location matching.
 */
class CategoryGalleryService
{
  public function __construct()
  {
    add_action('acf/init', [$this, 'registerFields']);

    // Register the custom matching logic for the "term_parent" rule
    add_filter('acf/location/rule_match/term_parent', [$this, 'matchTopLevelTerm'], 10, 3);
  }

  /**
   * Registers the ACF field group with a specific location rule for Top Level terms.
   */
  public function registerFields(): void
  {
    if (!function_exists('acf_add_local_field_group')) {
      return;
    }

    acf_add_local_field_group([
      'key' => 'group_category_showcase',
      'title' => 'Kategori Vitrini (Showcase)',
      'fields' => [
        [
          'key' => 'field_category_showcase_items',
          'label' => 'Showcase Items',
          'name' => 'category_showcase_items',
          'type' => 'repeater',
          'instructions' => 'Kategori menüsünde gösterilecek öne çıkan ürünleri ve görsellerini ekleyin.',
          'min' => 0,
          'max' => 0, // Unlimited
          'layout' => 'table', // Cleaner layout for image + product pairs
          'button_label' => 'Öğe Ekle',
          'sub_fields' => [
            [
              'key' => 'field_showcase_image',
              'label' => 'Görsel',
              'name' => 'image',
              'type' => 'image',
              'return_format' => 'array',
              'preview_size' => 'thumbnail',
              'library' => 'all',
              'required' => 1,
            ],
            [
              'key' => 'field_showcase_product',
              'label' => 'Ürün',
              'name' => 'product',
              'type' => 'post_object',
              'post_type' => ['product'],
              'return_format' => 'object', // Return object to get permalink easily later
              'ui' => 1,
              'multiple' => 0,
              'required' => 1,
            ],
          ],
        ],
      ],
      'location' => [
        [
          // Rule 1: Must be Product Category
          ['param' => 'taxonomy', 'operator' => '==', 'value' => 'product_cat'],
          // Rule 2: Parent must be "0" (Top Level)
          // We hook into this param name in the matchTopLevelTerm method below.
          ['param' => 'term_parent', 'operator' => '==', 'value' => '0'],
        ],
      ],
      'menu_order' => 5,
      'position' => 'normal',
      'style' => 'default',
      'label_placement' => 'top',
      'instruction_placement' => 'label',
      'active' => true,
    ]);
  }

  /**
   * Custom Location Rule Logic.
   * Matches if the term being edited has no parent (ID = 0).
   *
   * @param bool $match The current match status.
   * @param array $rule The rule being checked (from the location array above).
   * @param array $options Context data passed by ACF (e.g., current taxonomy).
   * @return bool True if rule matches, False otherwise.
   */
  public function matchTopLevelTerm($match, $rule, $options)
  {
    // 1. Check if we are checking for parent == 0
    if ($rule['value'] !== '0') {
      return $match;
    }

    // 2. Try to find the Term ID from the URL (standard WP Edit Term screen)
    // Note: $options['taxonomy'] is usually set by ACF, but term_id isn't always reliable in $options
    $termId = 0;

    if (isset($_GET['tag_ID'])) {
      $termId = (int) $_GET['tag_ID'];
    } elseif (isset($_POST['tag_ID'])) {
      // Handle AJAX save scenarios
      $termId = (int) $_POST['tag_ID'];
    }

    // 3. Logic
    if ($termId > 0) {
      // We are editing an existing term. Check its actual parent in the DB.
      $term = get_term($termId, 'product_cat');

      if ($term && !is_wp_error($term)) {
        // MATCH: If rule is '==' '0' and term parent is 0
        if ($rule['operator'] == '==') {
          return $term->parent == 0;
        }
        // MATCH: If rule is '!=' '0' and term parent is NOT 0
        if ($rule['operator'] == '!=') {
          return $term->parent != 0;
        }
      }
    } else {
      // termId is 0 or missing. We are on the "Add New" screen.
      // We explicitly return FALSE here to hide the gallery on the "Add New" screen,
      // keeping the UI clean as requested ("not present at all for non top level").
      return false;
    }

    return $match;
  }
}
