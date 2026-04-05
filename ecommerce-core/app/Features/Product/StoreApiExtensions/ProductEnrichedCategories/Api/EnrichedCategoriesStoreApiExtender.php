<?php

namespace App\Features\Product\StoreApiExtensions\ProductEnrichedCategories\Api;

use App\Shared\Api\WCStoreApi\StoreApiExtenderBase;
use App\Shared\Lang\DataTranslator;
use Automattic\WooCommerce\StoreApi\Schemas\V1\ProductSchema;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Extends WooCommerce Store API with enriched product category data.
 */
class EnrichedCategoriesStoreApiExtender extends StoreApiExtenderBase
{
  /**
   * @var DataTranslator
   */
  private DataTranslator $dataTranslator;

  /**
   * Constructor.
   *
   * @param DataTranslator $dataTranslator The data translation service.
   */
  public function __construct(DataTranslator $dataTranslator)
  {
    parent::__construct('enriched_categories');
    $this->dataTranslator = $dataTranslator;

    // Master Kill-Switch
    if (apply_filters('ecommerce_core_enable_enriched_categories_extender', true)) {
      if (class_exists(ProductSchema::class)) {
        $this->registerEndpoint(ProductSchema::IDENTIFIER);
      }
    }
  }

  /**
   * Extends product data with enriched categories.
   *
   * @param object $product Current product.
   * @return array An array containing the enriched categories.
   */
  public function extendProductData($product): array
  {
    if (!class_exists('WooCommerce') || !($product instanceof \WC_Product)) {
      return ['items' => []];
    }

    if (!is_object($product) || !method_exists($product, 'get_id')) {
      return ['items' => []];
    }

    $categories = [];
    $terms = get_the_terms($product->get_id(), 'product_cat');

    // Collection Filter: Allow themes to exclude certain categories (e.g. 'hidden-cat')
    $terms = apply_filters('ecommerce_core_enriched_categories_terms', $terms, $product);

    if (!$terms || is_wp_error($terms)) {
      return ['items' => apply_filters('ecommerce_core_product_enriched_categories_data', $categories, $product)];
    }

    foreach ($terms as $term) {
      $categoryData = [
        'id' => $term->term_id,
        'name' => $term->name,
        'slug' => $term->slug,
        'link' => get_term_link($term->term_id, 'product_cat'),
      ];

      // Use DataTranslator to fetch the translated 'name' field.
      // ACF for terms requires the ID format 'taxonomy_termID' (e.g., 'product_cat_12').
      // DataTranslator will handle the language suffix logic (e.g., 'name_en').
      $translatedName = $this->dataTranslator->getField('name', 'product_cat_' . $term->term_id);

      if (!empty($translatedName)) {
        $categoryData['translated_name'] = $translatedName;
      }

      $categories[] = $categoryData;
    }

    // Append-Only Filter: Modify the array of categories before sending
    $categories = apply_filters('ecommerce_core_product_enriched_categories_data', $categories, $product);

    return ['items' => $categories];
  }

  /**
   * Defines the schema for the enriched categories data.
   *
   * @return array The schema definition.
   */
  public function extendProductSchema(): array
  {
    $schema = [
      'items' => [
        'description' => 'Zenginleştirilmiş ürün kategori verisi',
        'type' => 'array',
        'readonly' => true,
        'items' => [
          'type' => 'object',
          'properties' => [
            'id' => ['description' => 'Kategori ID', 'type' => 'integer'],
            'name' => ['description' => 'Kategori adı (varsayılan dil)', 'type' => 'string'],
            'translated_name' => ['description' => 'Kategori adı (geçerli dile çevrilmiş)', 'type' => 'string'],
            'slug' => ['description' => 'Kategori slug\'ı', 'type' => 'string'],
            'link' => ['description' => 'Kategori URL\'si', 'type' => 'string'],
          ],
        ],
      ],
    ];

    return apply_filters('ecommerce_core_product_enriched_categories_schema', $schema);
  }
}
