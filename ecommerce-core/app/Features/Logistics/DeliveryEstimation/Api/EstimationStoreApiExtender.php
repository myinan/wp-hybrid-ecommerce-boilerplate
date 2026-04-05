<?php

namespace App\Features\Logistics\DeliveryEstimation\Api;

use App\Shared\Api\WCStoreApi\StoreApiExtenderBase;
use App\Features\Logistics\DeliveryEstimation\Domain\EstimationLogic;
use Automattic\WooCommerce\StoreApi\Schemas\V1\ProductSchema;
use Automattic\WooCommerce\StoreApi\Schemas\V1\CartSchema;
use Automattic\WooCommerce\StoreApi\Schemas\V1\CheckoutSchema;

if (!defined('ABSPATH')) {
  exit;
}

class EstimationStoreApiExtender extends StoreApiExtenderBase
{
  private EstimationLogic $logic;

  public function __construct(EstimationLogic $logic)
  {
    parent::__construct('delivery_estimation');
    $this->logic = $logic;

    if (class_exists(ProductSchema::class)) {
      $this->registerEndpoint(ProductSchema::IDENTIFIER);
    }
    if (class_exists(CartSchema::class)) {
      $this->registerEndpoint(CartSchema::IDENTIFIER);
    }
    if (class_exists(CheckoutSchema::class)) {
      $this->registerEndpoint(CheckoutSchema::IDENTIFIER);
    }
  }

  public function extendProductData($product): array
  {
    if (!$product instanceof \WC_Product) {
      return apply_filters('ecommerce_core_delivery_estimation_product_api_data', [], $product);
    }

    $proc = $this->logic->getProductProcessingTime($product->get_id());
    $chosenMethod = null;

    if (function_exists('WC') && !is_null(WC()->session) && !is_null(WC()->cart)) {
      $chosenMethod = WC()->session->get('chosen_shipping_methods')[0] ?? null;
    }

    if (!$chosenMethod && class_exists('WC_Shipping_Zones')) {
      $baseLocation = [
        'country'  => WC()->countries->get_base_country(),
        'state'    => WC()->countries->get_base_state(),
        'postcode' => WC()->countries->get_base_postcode(),
        'city'     => WC()->countries->get_base_city(),
      ];

      $zone = \WC_Shipping_Zones::get_zone_matching_package(['destination' => $baseLocation]);
      $methods = $zone->get_shipping_methods(true);

      if (!empty($methods)) {
        foreach ($methods as $method) {
          if ('flat_rate' === $method->id) {
            $chosenMethod = $method->id . ':' . $method->get_instance_id();
            break;
          }
        }
      }
    }

    $transit = $this->logic->getTransitTime($chosenMethod);

    $data = $this->logic->formatEstimate(
      $proc['min'] + $transit['min'],
      $proc['max'] + $transit['max']
    );

    return apply_filters('ecommerce_core_delivery_estimation_product_api_data', $data, $product);
  }

  public function extendCartData($cart = null): array
  {
    $data = $this->calculateOrderEstimate();
    return apply_filters('ecommerce_core_delivery_estimation_cart_api_data', $data, $cart);
  }

  public function extendCheckoutData($checkout = null): array
  {
    $data = $this->calculateOrderEstimate();
    return apply_filters('ecommerce_core_delivery_estimation_checkout_api_data', $data, $checkout);
  }

  private function calculateOrderEstimate(): array
  {
    if (!function_exists('WC') || is_null(WC()->cart) || WC()->cart->is_empty()) {
      return [];
    }

    $maxMinProc = 0;
    $maxMaxProc = 0;

    foreach (WC()->cart->get_cart() as $item) {
      $productId = $item['variation_id'] ?: $item['product_id'];
      $proc = $this->logic->getProductProcessingTime($productId);

      $maxMinProc = max($maxMinProc, $proc['min']);
      $maxMaxProc = max($maxMaxProc, $proc['max']);
    }

    $chosenMethod = null;
    if (!is_null(WC()->session)) {
      $chosenMethod = WC()->session->get('chosen_shipping_methods')[0] ?? null;
    }

    $transit = $this->logic->getTransitTime($chosenMethod);

    return $this->logic->formatEstimate(
      $maxMinProc + $transit['min'],
      $maxMaxProc + $transit['max']
    );
  }

  public function extendProductSchema(): array
  {
    return $this->getSchemaDefinition();
  }

  public function extendCartSchema(): array
  {
    return $this->getSchemaDefinition();
  }

  public function extendCheckoutSchema(): array
  {
    return $this->getSchemaDefinition();
  }

  private function getSchemaDefinition(): array
  {
    $schema = [
      'min_date'       => ['type' => 'string', 'readonly' => true],
      'max_date'       => ['type' => 'string', 'readonly' => true],
      'min_days'       => ['type' => 'integer', 'readonly' => true],
      'max_days'       => ['type' => 'integer', 'readonly' => true],
      'display_string' => ['type' => 'string', 'readonly' => true],
    ];

    return apply_filters('ecommerce_core_delivery_estimation_api_schema', $schema);
  }
}
