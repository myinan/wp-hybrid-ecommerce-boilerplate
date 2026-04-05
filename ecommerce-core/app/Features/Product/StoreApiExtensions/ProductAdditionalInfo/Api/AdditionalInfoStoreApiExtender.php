<?php

namespace App\Features\Product\StoreApiExtensions\ProductAdditionalInfo\Api;

use App\Shared\Api\WCStoreApi\StoreApiExtenderBase;
use Automattic\WooCommerce\StoreApi\Schemas\V1\ProductSchema;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Extends the Store API with additional product data not included by default.
 * This includes weight, dimensions, virtual/downloadable status, and tax info.
 */
class AdditionalInfoStoreApiExtender extends StoreApiExtenderBase
{
  /**
   * Constructor.
   */
  public function __construct()
  {
    // The new, more generic namespace for this extension's data
    parent::__construct('product_additional_info');

    // Master Kill-Switch
    if (apply_filters('ecommerce_core_enable_additional_info_extender', true)) {
      if (class_exists(ProductSchema::class)) {
        $this->registerEndpoint(ProductSchema::IDENTIFIER);
      }
    }
  }

  /**
   * Add additional data to the product response.
   * This works for both simple products and variations.
   *
   * @param object $product The product or variation object.
   * @return array Data to add under the extension namespace.
   */
  public function extendProductData($product): array
  {
    if (!class_exists('WooCommerce') || !($product instanceof \WC_Product)) {
      return [];
    }

    $weight = $product->get_weight();
    $dimensions = $product->get_dimensions(false); // Get raw values

    $data = [
      'is_virtual'      => $product->is_virtual(),
      'is_downloadable' => $product->is_downloadable(),
      'tax_status'      => $product->get_tax_status(),
      'tax_class'       => $product->get_tax_class(),
      'weight'          => !empty($weight) ? (float) $weight : null,
      'dimensions'      => [
        'length' => !empty($dimensions['length']) ? (float) $dimensions['length'] : null,
        'width'  => !empty($dimensions['width']) ? (float) $dimensions['width'] : null,
        'height' => !empty($dimensions['height']) ? (float) $dimensions['height'] : null,
      ],
      'weight_unit'     => get_option('woocommerce_weight_unit'),
      'dimension_unit'  => get_option('woocommerce_dimension_unit'),
    ];

    // Append-Only Filter: Allow themes to inject custom data (e.g., Warranty, Manufacturer)
    return apply_filters('ecommerce_core_product_additional_info_data', $data, $product);
  }

  /**
   * Define the schema for the new additional info data.
   *
   * @return array Schema data.
   */
  public function extendProductSchema(): array
  {
    $schema = [
      'is_virtual' => [
        'description' => 'Is the product virtual?',
        'type'        => 'boolean',
        'readonly'    => true,
      ],
      'is_downloadable' => [
        'description' => 'Is the product downloadable?',
        'type'        => 'boolean',
        'readonly'    => true,
      ],
      'tax_status' => [
        'description' => 'Tax status of the product.',
        'type'        => 'string',
        'readonly'    => true,
      ],
      'tax_class' => [
        'description' => 'Tax class of the product.',
        'type'        => 'string',
        'readonly'    => true,
      ],
      'weight' => [
        'description' => 'Product weight.',
        'type'        => ['number', 'null'],
        'readonly'    => true,
      ],
      'dimensions' => [
        'description' => 'Product dimensions (length, width, height).',
        'type'        => 'object',
        'readonly'    => true,
        'properties'  => [
          'length' => ['type' => ['number', 'null']],
          'width'  => ['type' => ['number', 'null']],
          'height' => ['type' => ['number', 'null']],
        ],
      ],
      'weight_unit' => [
        'description' => 'Unit for weight (e.g., kg, lbs).',
        'type'        => 'string',
        'readonly'    => true,
      ],
      'dimension_unit' => [
        'description' => 'Unit for dimensions (e.g., cm, in).',
        'type'        => 'string',
        'readonly'    => true,
      ],
    ];

    // Filter to append to the schema definition
    return apply_filters('ecommerce_core_product_additional_info_schema', $schema);
  }
}
