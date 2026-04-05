<?php

namespace App\Features\Cart\StoreApiExtensions\FreeShippingThreshold\Api;

use App\Shared\Api\WCStoreApi\StoreApiExtenderBase;
use Automattic\WooCommerce\StoreApi\Schemas\V1\CartSchema;
use Automattic\WooCommerce\Utilities\NumberUtil;

if (!defined('ABSPATH')) {
  exit;
}

class FreeShippingThresholdStoreApiExtender extends StoreApiExtenderBase
{
  public function __construct()
  {
    parent::__construct('free_shipping_threshold');

    if (class_exists(CartSchema::class)) {
      $this->registerEndpoint(CartSchema::IDENTIFIER);
    }
  }

  public function extendCartData($cart = null): array
  {
    $data = $this->getDefaultResponse();

    if (!function_exists('WC') || !WC()->cart) {
      return apply_filters('ecommerce_core_free_shipping_threshold_data', $data, $cart);
    }

    $wcCart = WC()->cart;
    $wcCart->calculate_totals();
    $wcCart->calculate_shipping();

    if ($wcCart->is_empty() || !$wcCart->needs_shipping()) {
      return apply_filters('ecommerce_core_free_shipping_threshold_data', $data, $cart);
    }

    $shipping_packages = $wcCart->get_shipping_packages();
    if (empty($shipping_packages)) {
      return apply_filters('ecommerce_core_free_shipping_threshold_data', $data, $cart);
    }

    // Find the free shipping method for the first package
    $shipping_zone = \WC_Shipping_Zones::get_zone_matching_package($shipping_packages[0]);
    $shipping_methods = $shipping_zone->get_shipping_methods(true);

    foreach ($shipping_methods as $shipping_method) {
      if ('free_shipping' === $shipping_method->id && $shipping_method->is_enabled()) {
        $data = $this->getFreeShippingData($shipping_method, $wcCart);
        break; // Only process the first active free shipping method
      }
    }

    // Filter the final threshold data
    return apply_filters('ecommerce_core_free_shipping_threshold_data', $data, $cart);
  }

  private function getFreeShippingData(\WC_Shipping_Free_Shipping $shipping_method, \WC_Cart $cart): array
  {
    $has_coupon = false;
    $has_met_min_amount = false;
    $threshold = null;
    $amount_needed = null;

    $requires = $shipping_method->get_option('requires', '');
    $min_amount = (float) $shipping_method->get_option('min_amount', 0);
    $ignore_discounts = $shipping_method->get_option('ignore_discounts', 'no');

    if (in_array($requires, ['coupon', 'either', 'both'], true)) {
      $coupons = $cart->get_coupons();
      if ($coupons) {
        foreach ($coupons as $coupon) {
          if ($coupon->is_valid() && $coupon->get_free_shipping()) {
            $has_coupon = true;
            break;
          }
        }
      }
    }

    if (in_array($requires, ['min_amount', 'either', 'both'], true) && $min_amount > 0) {
      $subtotal_for_shipping = $cart->get_displayed_subtotal();

      if ('no' === $ignore_discounts) {
        $subtotal_for_shipping -= $cart->get_discount_total();
        if ($cart->display_prices_including_tax()) {
          $subtotal_for_shipping -= $cart->get_discount_tax();
        }
      }

      $threshold = $min_amount;
      if (NumberUtil::round($subtotal_for_shipping, wc_get_price_decimals()) >= $threshold) {
        $has_met_min_amount = true;
      }
      $amount_needed = max(0, $threshold - $subtotal_for_shipping);
    }

    $is_available = false;
    switch ($requires) {
      case 'min_amount':
        $is_available = $has_met_min_amount;
        break;
      case 'coupon':
        $is_available = $has_coupon;
        break;
      case 'both':
        $is_available = $has_met_min_amount && $has_coupon;
        break;
      case 'either':
        $is_available = $has_met_min_amount || $has_coupon;
        break;
      default:
        $is_available = true;
        break;
    }

    return [
      'is_free_shipping_available' => $is_available,
      'requirement' => !empty($requires) ? $requires : 'none',
      'has_free_shipping_coupon' => $has_coupon,
      'has_met_min_amount' => $has_met_min_amount,
      'threshold' => $threshold !== null ? (int) round($threshold * (10 ** wc_get_price_decimals())) : null,
      'amount_needed' => $amount_needed !== null ? (int) round($amount_needed * (10 ** wc_get_price_decimals())) : null,
    ];
  }

  private function getDefaultResponse(): array
  {
    return [
      'is_free_shipping_available' => false,
      'requirement' => 'not_configured',
      'has_free_shipping_coupon' => false,
      'has_met_min_amount' => false,
      'threshold' => null,
      'amount_needed' => null,
    ];
  }

  public function extendCartSchema(): array
  {
    $schema = [
      'is_free_shipping_available' => [
        'description' => 'Indicates if a free shipping method is currently available for the cart.',
        'type' => 'boolean',
        'readonly' => true,
      ],
      'requirement' => [
        'description' => 'The condition required to activate free shipping.',
        'type' => 'string',
        'enum' => ['min_amount', 'coupon', 'either', 'both', 'none', 'not_configured'],
        'readonly' => true,
      ],
      'has_free_shipping_coupon' => [
        'description' => 'Indicates if a valid free shipping coupon is currently applied to the cart.',
        'type' => 'boolean',
        'readonly' => true,
      ],
      'has_met_min_amount' => [
        'description' => 'Indicates if the cart subtotal has met the minimum amount for free shipping.',
        'type' => 'boolean',
        'readonly' => true,
      ],
      'threshold' => [
        'description' => 'The minimum cart total required for free shipping, in minor units. Null if not applicable.',
        'type' => ['integer', 'null'],
        'readonly' => true,
      ],
      'amount_needed' => [
        'description' => 'The amount remaining to reach the free shipping threshold, in minor units. Null if not applicable, 0 if met.',
        'type' => ['integer', 'null'],
        'readonly' => true,
      ],
    ];

    return apply_filters('ecommerce_core_free_shipping_threshold_schema', $schema);
  }
}
