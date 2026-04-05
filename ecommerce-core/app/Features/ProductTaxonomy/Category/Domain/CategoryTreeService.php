<?php

namespace App\Features\ProductTaxonomy\Category\Domain;

use App\Shared\Lang\DataTranslator;
use App\Shared\Lang\LanguageManager\LanguageManagerInterface;
use App\Shared\Cache\CacheInterface;

if (!defined('ABSPATH')) {
  exit;
}

/**
 * Domain service for managing the hierarchical product category tree.
 * 
 * This service handles the construction, translation, sorting, and caching
 * of the category hierarchy. It acts as the Single Source of Truth (SSOT)
 * for both the REST API and PHP template data providers.
 */
class CategoryTreeService
{
  private DataTranslator $dataTranslator;
  private LanguageManagerInterface $languageManager;
  private CacheInterface $cache;

  public function __construct(
    DataTranslator $dataTranslator,
    LanguageManagerInterface $languageManager,
    CacheInterface $cache
  ) {
    $this->dataTranslator = $dataTranslator;
    $this->languageManager = $languageManager;
    $this->cache = $cache;
  }

  /**
   * Retrieves the fully processed category tree.
   * Logic: Check Cache -> If miss, build and store -> Return.
   */
  public function getTree(): array
  {
    $currentLang = $this->languageManager->getCurrentLanguageCode();

    // 1. Try to fetch from the unified theme cache (product_cat_tree group)
    $tree = $this->cache->get($currentLang, 'product_cat_tree');

    if ($tree === false) {
      // 2. Cache Miss: Build the recursive structure from the database
      $tree = $this->buildFullTree();

      // 3. Store in cache for 12 hours (Automatically invalidated by hooks in cache-rules.php)
      $this->cache->set($currentLang, $tree, 12 * HOUR_IN_SECONDS, 'product_cat_tree');
    }

    return $tree;
  }

  /**
   * Internal recursive logic to fetch categories and assemble the hierarchy.
   */
  private function buildFullTree(): array
  {
    $excludeSlugs = ['genel', 'uncategorized'];

    // Step 1: Get the term IDs for the slugs we want to exclude.
    $excludeIds = get_terms([
      'taxonomy'   => 'product_cat',
      'fields'     => 'ids',       // Only get the IDs, which is more efficient.
      'slug'       => $excludeSlugs,
      'hide_empty' => false,
    ]);

    if (is_wp_error($excludeIds)) {
      $excludeIds = [];
    }

    // Step 2: Fetch all product categories
    $queryArgs = [
      'taxonomy'   => 'product_cat',
      'hide_empty' => false,
      'exclude'    => $excludeIds,
    ];

    // Filter: Allow themes to modify the base query args (e.g. hide empty categories globally)
    $queryArgs = apply_filters('ecommerce_core_category_tree_query_args', $queryArgs);

    $terms = get_terms($queryArgs);

    if (is_wp_error($terms) || empty($terms)) {
      return [];
    }

    // Phase 1: Create a flat map and apply translations/extensions
    $map = [];
    foreach ($terms as $term) {
      $termId = $term->term_id;
      $acfId = 'product_cat_' . $termId;

      // Resolve Translated Content via DataTranslator
      $translatedName = $this->dataTranslator->getField('name', $acfId);
      $translatedDescription = $this->dataTranslator->getField('description', $acfId);

      // Use the translated value if available, otherwise fall back to the default term property.
      $finalName = !empty($translatedName) ? $translatedName : $term->name;
      $finalDescription = !empty($translatedDescription) ? $translatedDescription : $term->description;

      $decodedName = html_entity_decode($finalName);
      $decodedDescription = html_entity_decode($finalDescription);

      // Resolve Custom Menu Order
      $order = get_term_meta($termId, 'order', true);

      // Construct Node (Keys are snake_case for API consistency)
      $node = [
        'id'          => (int) $termId,
        'parent'      => (int) $term->parent,
        'name'        => $decodedName, // Use the decoded name
        'slug'        => $term->slug,
        'description' => $decodedDescription, // Use the decoded description
        'count'       => (int) $term->count,
        'link'        => get_term_link($term),
        'menu_order'  => !empty($order) ? (int) $order : 0,
        'children'    => [],
      ];

      // --- EXTENSIONS FOR TOP LEVEL NODES ---
      if ($term->parent === 0) {
        // A. Offcanvas Background Image
        $offcanvasImg = get_field('category_offcanvas_image', $acfId);
        $node['image'] = $offcanvasImg ? $offcanvasImg['url'] : '';

        // B. Showcase Gallery Items (Repeater)
        $showcase = [];
        if (function_exists('have_rows') && have_rows('category_showcase_items', $acfId)) {
          while (have_rows('category_showcase_items', $acfId)) {
            the_row();
            $img = get_sub_field('image');
            $prod = get_sub_field('product');
            if ($img && $prod) {
              $showcase[] = [
                'image' => ['url' => $img['url'], 'alt' => $img['alt']],
                'link'  => get_permalink($prod->ID),
                'title' => get_the_title($prod->ID)
              ];
            }
          }
        }
        $node['showcase'] = $showcase;
      } else {
        // --- EXTENSIONS FOR SUB-CATEGORIES ---
        // Fetch the standard WooCommerce thumbnail for use in nested navigation
        $thumbId = get_term_meta($termId, 'thumbnail_id', true);
        $node['image'] = $thumbId ? wp_get_attachment_url($thumbId) : '';
      }

      // Filter: Allow themes to inject custom data into specific tree nodes (e.g. 'is_new')
      $node = apply_filters('ecommerce_core_category_tree_node_data', $node, $term);

      $map[$termId] = $node;
    }

    // Phase 2: Build the nested hierarchy
    $tree = [];
    foreach ($map as $id => &$node) {
      if ($node['parent'] === 0) {
        $tree[] = &$node;
      } elseif (isset($map[$node['parent']])) {
        $map[$node['parent']]['children'][] = &$node;
      }
    }
    unset($node);

    // Phase 3: Recursively sort all levels by menu_order
    $this->sortTree($tree);

    return $tree;
  }

  /**
   * Helper to recursively sort node arrays by the menu_order property.
   */
  private function sortTree(array &$nodes): void
  {
    usort($nodes, fn($a, $b) => $a['menu_order'] <=> $b['menu_order']);
    foreach ($nodes as &$node) {
      if (!empty($node['children'])) {
        $this->sortTree($node['children']);
      }
    }
  }
}
