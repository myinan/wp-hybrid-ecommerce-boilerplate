<?php

namespace App\Features\Product\StoreApiExtensions\ProductRelated\Api;

use App\Shared\Api\WCStoreApi\StoreApiExtenderBase;
use Automattic\WooCommerce\StoreApi\Schemas\V1\ProductSchema;

/**
 * Class RelatedProductsStoreApiExtender
 *
 * Extends the WooCommerce Store API Products endpoint to include related product IDs.
 */
class RelatedProductsStoreApiExtender extends StoreApiExtenderBase
{
  /**
   * Constructor
   */
  public function __construct()
  {
    parent::__construct('related_products');

    // Master Kill-Switch: Extremely useful if the client uses an AI recommendation engine (e.g. Nosto)
    if (apply_filters('ecommerce_core_enable_related_products_extender', true)) {
      if (class_exists(ProductSchema::class)) {
        $this->registerEndpoint(ProductSchema::IDENTIFIER);
      }
    }
  }

  /**
   * Get the data to extend the product response.
   *
   * @param object $product The product object.
   * @return array Data to add under the extension namespace.
   */
  public function extendProductData($product): array
  {
    $default_response = [
      'upsell_ids' => [],
      'cross_sell_ids' => [],
    ];

    if (!class_exists('WooCommerce') || !($product instanceof \WC_Product)) {
      return apply_filters('ecommerce_core_product_related_data', $default_response, $product);
    }

    if ($product->is_type('variation')) {
      return apply_filters('ecommerce_core_product_related_data', $default_response, $product);
    }

    // Get, sanitize, and re-index upsell IDs to ensure it's a JSON array
    $upsellIds = array_map('intval', $product->get_upsell_ids());
    $upsellIds = array_values(array_unique(array_filter($upsellIds)));
    
    // Filter: Allow themes to dynamically inject or remove upsells based on custom logic
    $upsellIds = apply_filters('ecommerce_core_product_upsell_ids', $upsellIds, $product);

    // Get, sanitize, and re-index cross-sell IDs
    $crossSellIds = array_map('intval', $product->get_cross_sell_ids());
    $crossSellIds = array_values(array_unique(array_filter($crossSellIds)));
    
    // Filter: Allow themes to dynamically inject or remove cross-sells based on custom logic
    $crossSellIds = apply_filters('ecommerce_core_product_cross_sell_ids', $crossSellIds, $product);

    $data = [
      'upsell_ids' => $upsellIds,
      'cross_sell_ids' => $crossSellIds,
    ];

    return apply_filters('ecommerce_core_product_related_data', $data, $product);
  }

  /**
   * Get the schema modifications for the product endpoint.
   *
   * @return array Schema data to add under the extension namespace.
   */
  public function extendProductSchema(): array
  {
    $schema = [
      'upsell_ids' => [
        'description' => 'List of upsell product IDs.',
        'type'        => 'array',
        'context'     => ['view', 'edit'],
        'readonly'    => true,
        'items'       => [
          'type' => 'integer',
        ],
      ],
      'cross_sell_ids' => [
        'description' => 'List of cross-sell product IDs.',
        'type'        => 'array',
        'context'     => ['view', 'edit'],
        'readonly'    => true,
        'items'       => [
          'type' => 'integer',
        ],
      ],
    ];

    return apply_filters('ecommerce_core_product_related_schema', $schema);
  }
}