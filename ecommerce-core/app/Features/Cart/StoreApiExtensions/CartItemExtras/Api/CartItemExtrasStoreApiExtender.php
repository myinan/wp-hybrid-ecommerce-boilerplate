<?php

namespace App\Features\Cart\StoreApiExtensions\CartItemExtras\Api;

use App\Shared\Api\WCStoreApi\StoreApiExtenderBase;
use Automattic\WooCommerce\StoreApi\Schemas\V1\CartItemSchema;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

class CartItemExtrasStoreApiExtender extends StoreApiExtenderBase
{
  public function __construct()
  {
    parent::__construct('cart_item_extras');

    if (class_exists(CartItemSchema::class)) {
      $this->registerEndpoint(CartItemSchema::IDENTIFIER);
    }
  }

  public function extendCartItemData($cart_item): array
  {
    $product = $cart_item['data'] ?? null;
    $catalogPrice = "0";
    $isEligible = false;
    $buyX = 0;
    $payY = 0;

    if ($product) {
      $id = $product->get_id();
      $catalogPrice = get_post_meta($id, '_price', true);

      // --- Promotion Eligibility Check ---
      // Allow client themes to override where the promo rules come from (decouples from ACF)
      $promoRules = apply_filters('ecommerce_core_cart_item_promo_rules', [
        'is_enabled'          => function_exists('get_field') ? get_field('enable_buy_x_pay_y', 'option') : false,
        'buy_x'               => function_exists('get_field') ? (int) get_field('buy_x_qty', 'option') : 0,
        'pay_y'               => function_exists('get_field') ? (int) get_field('pay_y_qty', 'option') : 0,
        'eligible_categories' => function_exists('get_field') ? (get_field('buy_x_eligible_categories', 'option') ?: []) : [],
        'eligible_products'   => function_exists('get_field') ? (get_field('buy_x_eligible_products', 'option') ?: []) : []
      ], $product, $cart_item);

      if ($promoRules['is_enabled']) {
        $buyX = $promoRules['buy_x'];
        $payY = $promoRules['pay_y'];

        // Global Eligibility
        if (empty($promoRules['eligible_categories']) && empty($promoRules['eligible_products'])) {
          $isEligible = true;
        } else {
          // Check Product ID (Variation ID or Parent ID)
          $checkId = $product->get_id();
          $parentId = $product->get_parent_id();

          if (in_array($checkId, $promoRules['eligible_products']) || ($parentId && in_array($parentId, $promoRules['eligible_products']))) {
            $isEligible = true;
          }
          // Check Categories (Always checked against Parent ID for variations)
          else if (!empty($promoRules['eligible_categories'])) {
            $catCheckId = $parentId ?: $checkId;
            $productCatIds = wc_get_product_term_ids($catCheckId, 'product_cat');
            if (count(array_intersect($productCatIds, $promoRules['eligible_categories'])) > 0) {
              $isEligible = true;
            }
          }
        }
      }
    }

    $data = [
      'parent_id'      => ($product instanceof \WC_Product_Variation) ? $product->get_parent_id() : 0,
      'catalog_price'  => (string) $catalogPrice,
      'promo_eligible' => $isEligible,
      'promo_buy'      => $buyX,
      'promo_pay'      => $payY,
    ];

    // Filter the final data payload returned to the Store API
    return apply_filters('ecommerce_core_cart_item_extras_data', $data, $cart_item, $product);
  }

  public function extendCartItemSchema(): array
  {
    $schema = [
      'parent_id' => [
        'description' => 'The parent product ID.',
        'type'        => 'integer',
        'readonly'    => true,
      ],
      'catalog_price' => [
        'description' => 'The original unfiltered price from the database.',
        'type'        => 'string',
        'readonly'    => true,
      ],
      'promo_eligible' => [
        'description' => 'Eligible for Buy X Pay Y.',
        'type'        => 'boolean',
        'readonly'    => true,
      ],
      'promo_buy' => [
        'description' => 'Buy Quantity.',
        'type'        => 'integer',
        'readonly'    => true,
      ],
      'promo_pay' => [
        'description' => 'Pay Quantity.',
        'type'        => 'integer',
        'readonly'    => true,
      ],
    ];

    // Filter the schema definition
    return apply_filters('ecommerce_core_cart_item_extras_schema', $schema);
  }
}
