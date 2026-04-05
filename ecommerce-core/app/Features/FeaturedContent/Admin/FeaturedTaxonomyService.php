<?php

namespace App\Features\FeaturedContent\Admin;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Adds a "Featured" toggle to product taxonomies (Category, Tag).
 * Handles ACF fields, Admin Columns, and AJAX toggling.
 */
class FeaturedTaxonomyService
{
  /**
   * Defines which taxonomies support the "Featured" functionality.
   * Client themes can filter this to add 'product_brand', 'portfolio_cat', etc.
   */
  private function getSupportedTaxonomies(): array
  {
    return apply_filters('ecommerce_core_featured_taxonomies', ['product_cat', 'product_tag']);
  }

  public function __construct()
  {
    // 1. Register ACF Fields
    add_action('acf/init', [$this, 'registerFields']);

    // 2. Add "Featured" Column to Admin Tables & Render Content
    // We loop through supported taxonomies to register hooks dynamically
    $taxonomies = $this->getSupportedTaxonomies();
    foreach ($taxonomies as $tax) {
      add_filter("manage_edit-{$tax}_columns", [$this, 'addFeaturedColumn']);
      add_action("manage_{$tax}_custom_column", [$this, 'renderFeaturedColumnContent'], 10, 3);
    }

    // 3. Enqueue Admin Assets (JS/CSS for the toggle)
    add_action('admin_enqueue_scripts', [$this, 'enqueueAdminAssets']);

    // 4. Register AJAX Handler
    add_action('wp_ajax_toggle_featured_term', [$this, 'handleAjaxToggle']);
  }

  /**
   * Registers the "Is Featured" ACF field for taxonomies.
   */
  public function registerFields(): void
  {
    if (!function_exists('acf_add_local_field_group')) {
      return;
    }

    $locations = [];
    $taxonomies = $this->getSupportedTaxonomies();

    foreach ($taxonomies as $tax) {
      $locations[] = [['param' => 'taxonomy', 'operator' => '==', 'value' => $tax]];
    }

    if (empty($locations)) return;

    acf_add_local_field_group([
      'key' => 'group_featured_taxonomy_settings',
      'title' => 'Featured Settings',
      'fields' => [
        [
          'key' => 'field_is_featured_term',
          'label' => 'Öne Çıkanlar', // Updated label
          'name' => 'is_featured',
          'type' => 'true_false',
          'instructions' => 'Enable to feature this item in the frontend panels.',
          'message' => 'Öne Çıkan Olarak İşaretle', // Updated message
          'default_value' => 0,
          'ui' => 1,
        ],
      ],
      'location' => $locations,
      'menu_order' => 0,
      'position' => 'normal',
      'style' => 'default',
      'label_placement' => 'top',
      'instruction_placement' => 'label',
      'active' => true,
    ]);
  }

  /**
   * Adds the 'featured' column header with a star icon.
   */
  public function addFeaturedColumn(array $columns): array
  {
    $newColumns = [];
    foreach ($columns as $key => $title) {
      if ($key === 'name') {
        // Use a span with dashicons class for the header icon
        // Added title attribute for hover tooltip
        $newColumns['featured'] = '<span class="dashicons dashicons-star-filled tips" data-tip="Öne Çıkanlar" title="Öne Çıkanlar"></span>';
      }
      $newColumns[$key] = $title;
    }
    return $newColumns;
  }

  /**
   * Renders the content (Star Icon) for the column.
   */
  public function renderFeaturedColumnContent($content, $columnName, $termId): string
  {
    if ($columnName !== 'featured') {
      return $content;
    }

    // Get the current state via ACF or native meta
    // ACF stores true_false as '1' or '0'
    $isFeatured = get_term_meta($termId, 'is_featured', true);
    $isFeatured = ($isFeatured === '1' || $isFeatured === 1);

    $iconClass = $isFeatured ? 'dashicons-star-filled' : 'dashicons-star-empty';
    // Use translated title for accessibility and initial hover state
    $title = $isFeatured ? 'Öne Çıkanlardan Çıkar' : 'Öne Çıkanlara Ekle';
    $screen = get_current_screen();
    $taxonomy = $screen ? $screen->taxonomy : 'product_cat';

    // Output HTML directly. JS will bind to .featured-term-toggle
    return sprintf(
      '<a href="#" class="featured-term-toggle" data-term-id="%d" data-taxonomy="%s" data-nonce="%s" title="%s" aria-label="%s"><span class="dashicons %s"></span></a>',
      esc_attr($termId),
      esc_attr($taxonomy),
      wp_create_nonce('toggle_featured_term_' . $termId),
      esc_attr($title),
      esc_attr($title),
      $iconClass
    );
  }

  /**
   * Enqueues the JS and CSS for the interactive toggle.
   */
  public function enqueueAdminAssets(): void
  {
    $screen = get_current_screen();

    // Only load on edit-tags screens for our supported taxonomies
    if (!$screen || !in_array($screen->taxonomy, $this->getSupportedTaxonomies())) {
      return;
    }

    $pluginUri = ECOMMERCE_CORE_URL;
    $assetsPath = 'app/Features/FeaturedContent/Admin/assets/';

    // Inline CSS for the star color and column width
    wp_add_inline_style('dashboard', '
      /* Toggle Button Styles */
      .featured-term-toggle { text-decoration: none; outline: none; box-shadow: none; }
      .featured-term-toggle:focus { box-shadow: none; }
      
      /* Icon Colors */
      .featured-term-toggle .dashicons-star-filled { color: #f0ad4e; }
      .featured-term-toggle .dashicons-star-empty { color: #ccc; }
      .featured-term-toggle:hover .dashicons-star-empty { color: #f0ad4e; }
      
      /* Column Width & Alignment */
      th.column-featured { width: 48px; text-align: center; }
      td.column-featured { text-align: center; }
      
      /* Header Icon Styling */
      th.column-featured .dashicons { 
        font-size: 16px; 
        height: 16px; 
        width: 16px; 
        line-height: 1;
        vertical-align: middle;
        color: #555;
      }
    ');

    wp_enqueue_script(
      'featured-term-toggle',
      $pluginUri . $assetsPath . 'js/featuredTermToggle.js',
      ['jquery'],
      '1.0.0',
      true
    );
  }

  /**
   * AJAX Handler to toggle the meta field.
   */
  public function handleAjaxToggle(): void
  {
    $termId = isset($_POST['term_id']) ? intval($_POST['term_id']) : 0;
    $nonce = isset($_POST['nonce']) ? $_POST['nonce'] : '';

    if (!$termId || !wp_verify_nonce($nonce, 'toggle_featured_term_' . $termId)) {
      wp_send_json_error('Invalid request');
    }

    if (!current_user_can('manage_categories')) {
      wp_send_json_error('Permission denied');
    }

    $currentValue = get_term_meta($termId, 'is_featured', true);
    $newValue = ($currentValue === '1' || $currentValue === 1) ? '0' : '1';

    // Update meta. We use '0' and '1' to match ACF's true/false storage.
    update_term_meta($termId, 'is_featured', $newValue);

    // Prepare success response
    $isFeatured = $newValue === '1';
    $title = $isFeatured ? 'Öne Çıkanlardan Çıkar' : 'Öne Çıkanlara Ekle';

    wp_send_json_success([
      'new_value' => $newValue,
      'is_featured' => $isFeatured,
      'new_title' => $title
    ]);
  }
}
