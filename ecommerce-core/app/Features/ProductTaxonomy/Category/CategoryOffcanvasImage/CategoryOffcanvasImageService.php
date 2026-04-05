<?php

namespace App\Features\ProductTaxonomy\Category\CategoryOffcanvasImage;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Handles the registration of the Category Offcanvas Image ACF field.
 * Restricts visibility strictly to Top-Level categories via custom location matching.
 */
class CategoryOffcanvasImageService
{
  public function __construct()
  {
    add_action('acf/init', [$this, 'registerFields']);

    // Register unique logic for matching top-level terms for this specific field group.
    add_filter('acf/location/rule_match/term_parent', [$this, 'matchTopLevelTerm'], 10, 3);
  }

  public function registerFields(): void
  {
    if (!function_exists('acf_add_local_field_group')) {
      return;
    }

    acf_add_local_field_group([
      'key' => 'group_category_offcanvas_image',
      'title' => 'Kategori Mobil Menü Görseli',
      'fields' => [
        [
          'key' => 'field_category_offcanvas_bg_image',
          'label' => 'Mobil Menü Arkaplan Görseli',
          'name' => 'category_offcanvas_image',
          'type' => 'image',
          'instructions' => 'Mobil menüde bu kategori için arka plan olarak kullanılacak geniş görsel.',
          'return_format' => 'array',
          'preview_size' => 'medium',
          'library' => 'all',
          'required' => 0,
        ],
      ],
      'location' => [
        [
          ['param' => 'taxonomy', 'operator' => '==', 'value' => 'product_cat'],
          ['param' => 'term_parent', 'operator' => '==', 'value' => '0'], // Custom rule: Top Level Only
        ],
      ],
      'menu_order' => 6,
      'position' => 'normal',
      'style' => 'default',
      'label_placement' => 'top',
      'instruction_placement' => 'label',
      'active' => true,
    ]);
  }

  /**
   * Custom Location Rule Logic.
   * Checks if the term being edited has parent == 0.
   */
  public function matchTopLevelTerm($match, $rule, $options)
  {
    if ($rule['value'] !== '0') {
      return $match;
    }

    $termId = 0;

    if (isset($_GET['tag_ID'])) {
      $termId = (int) $_GET['tag_ID'];
    } elseif (isset($_POST['tag_ID'])) {
      $termId = (int) $_POST['tag_ID'];
    }

    if ($termId > 0) {
      $term = get_term($termId, 'product_cat');
      if ($term && !is_wp_error($term)) {
        if ($rule['operator'] == '==') {
          return $term->parent == 0;
        }
        if ($rule['operator'] == '!=') {
          return $term->parent != 0;
        }
      }
    } else {
      // Hide on "Add New" screen to keep UI clean
      return false;
    }

    return $match;
  }
}
