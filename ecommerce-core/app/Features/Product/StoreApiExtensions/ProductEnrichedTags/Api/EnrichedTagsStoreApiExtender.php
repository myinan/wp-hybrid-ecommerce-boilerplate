<?php

namespace App\Features\Product\StoreApiExtensions\ProductEnrichedTags\Api;

use App\Shared\Api\WCStoreApi\StoreApiExtenderBase;
use App\Shared\Lang\DataTranslator;
use Automattic\WooCommerce\StoreApi\Schemas\V1\ProductSchema;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Extends WooCommerce Store API with enriched product tag data.
 */
class EnrichedTagsStoreApiExtender extends StoreApiExtenderBase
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
    parent::__construct('enriched_tags');
    $this->dataTranslator = $dataTranslator;

    // Master Kill-Switch
    if (apply_filters('ecommerce_core_enable_enriched_tags_extender', true)) {
      if (class_exists(ProductSchema::class)) {
        $this->registerEndpoint(ProductSchema::IDENTIFIER);
      }
    }
  }

  /**
   * Extends product data with enriched tags.
   *
   * @param object $product Current product.
   * @return array An array containing the enriched tags.
   */
  public function extendProductData($product): array
  {
    if (!class_exists('WooCommerce') || !($product instanceof \WC_Product)) {
      return ['items' => []];
    }

    if (!is_object($product) || !method_exists($product, 'get_id')) {
      return ['items' => []];
    }

    $tags = [];
    $terms = get_the_terms($product->get_id(), 'product_tag');

    // Collection Filter: Allow themes to exclude certain tags
    $terms = apply_filters('ecommerce_core_enriched_tags_terms', $terms, $product);

    if (!$terms || is_wp_error($terms)) {
      return ['items' => apply_filters('ecommerce_core_product_enriched_tags_data', $tags, $product)];
    }

    foreach ($terms as $term) {
      $tagData = [
        'id' => $term->term_id,
        'name' => $term->name,
        'slug' => $term->slug,
        'link' => get_term_link($term->term_id, 'product_tag'),
      ];

      // Use DataTranslator to fetch the translated 'name' field.
      // ACF for tags requires the ID format 'product_tag_ID'.
      $translatedName = $this->dataTranslator->getField('name', 'product_tag_' . $term->term_id);

      if (!empty($translatedName)) {
        $tagData['translated_name'] = $translatedName;
      }

      $tags[] = $tagData;
    }

    // Append-Only Filter: Modify the array of tags before sending
    $tags = apply_filters('ecommerce_core_product_enriched_tags_data', $tags, $product);

    return ['items' => $tags];
  }

  /**
   * Defines the schema for the enriched tags data.
   *
   * @return array The schema definition.
   */
  public function extendProductSchema(): array
  {
    $schema = [
      'items' => [
        'description' => 'Zenginleştirilmiş ürün etiket verisi',
        'type' => 'array',
        'readonly' => true,
        'items' => [
          'type' => 'object',
          'properties' => [
            'id' => ['description' => 'Etiket ID', 'type' => 'integer'],
            'name' => ['description' => 'Etiket adı (varsayılan dil)', 'type' => 'string'],
            'translated_name' => ['description' => 'Etiket adı (geçerli dile çevrilmiş)', 'type' => 'string'],
            'slug' => ['description' => 'Etiket slug\'ı', 'type' => 'string'],
            'link' => ['description' => 'Etiket URL\'si', 'type' => 'string'],
          ],
        ],
      ],
    ];

    return apply_filters('ecommerce_core_product_enriched_tags_schema', $schema);
  }
}
