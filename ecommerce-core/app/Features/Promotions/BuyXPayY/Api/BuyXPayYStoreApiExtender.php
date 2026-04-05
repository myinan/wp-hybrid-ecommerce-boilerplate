<?php

namespace App\Features\Promotions\BuyXPayY\Api;

use App\Shared\Api\WCStoreApi\StoreApiExtenderBase;
use Automattic\WooCommerce\StoreApi\Schemas\V1\ProductSchema;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Extends the Store API Product response to indicate eligibility for "Buy X Pay Y".
 */
class BuyXPayYStoreApiExtender extends StoreApiExtenderBase
{
  public function __construct()
  {
    parent::__construct('buy_x_pay_y_promotion');

    // Master Kill-Switch
    if (apply_filters('ecommerce_core_enable_buy_x_pay_y_extender', true)) {
      if (class_exists(ProductSchema::class)) {
        $this->registerEndpoint(ProductSchema::IDENTIFIER);
      }
    }
  }

  /**
   * Add eligibility data to product response.
   */
  public function extendProductData($product): array
  {
    if (!function_exists('get_field')) {
      return ['is_eligible' => false];
    }

    // 1. Check if Promotion is Enabled Globally
    $isEnabled = get_field('enable_buy_x_pay_y', 'option');
    if (!$isEnabled) {
      return ['is_eligible' => false];
    }

    // 2. Get Rules
    $buyX = (int) get_field('buy_x_qty', 'option');
    $payY = (int) get_field('pay_y_qty', 'option');
    $eligibleCategories = get_field('buy_x_eligible_categories', 'option') ?: [];
    $eligibleProducts   = get_field('buy_x_eligible_products', 'option') ?: [];

    // 3. Determine Eligibility
    $isEligible = false;
    $productId = $product->get_id();

    // Global Eligibility (if no filters set)
    if (empty($eligibleCategories) && empty($eligibleProducts)) {
      $isEligible = true;
    } else {
      // Direct Product Match
      if (in_array($productId, $eligibleProducts)) {
        $isEligible = true;
      }
      // Category Match
      else if (!empty($eligibleCategories)) {
        $productCatIds = $product->get_category_ids();
        // Check for intersection between product cats and eligible cats
        if (count(array_intersect($productCatIds, $eligibleCategories)) > 0) {
          $isEligible = true;
        }
      }
    }

    $data = [
      'is_eligible' => $isEligible,
      'buy_qty'     => $buyX,
      'pay_qty'     => $payY
    ];

    // Append-Only Filter: Modify the response payload
    return apply_filters('ecommerce_core_buy_x_pay_y_api_data', $data, $product);
  }

  public function extendProductSchema(): array
  {
    $schema = [
      'is_eligible' => [
        'description' => 'Is this product eligible for Buy X Pay Y promotion.',
        'type'        => 'boolean',
        'readonly'    => true,
      ],
      'buy_qty' => [
        'description' => 'The X value (Buy Quantity).',
        'type'        => 'integer',
        'readonly'    => true,
      ],
      'pay_qty' => [
        'description' => 'The Y value (Pay Quantity).',
        'type'        => 'integer',
        'readonly'    => true,
      ],
    ];

    return apply_filters('ecommerce_core_buy_x_pay_y_api_schema', $schema);
  }
}
