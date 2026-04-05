<?php

namespace App\Features\Cart;

use App\Core\DI\DIContainer;
use App\Features\Cart\StoreApiExtensions\FreeShippingThreshold\Api\FreeShippingThresholdStoreApiExtender;
use App\Features\Cart\StoreApiExtensions\FreeShippingThreshold\FreeShippingThresholdService;
use App\Features\Cart\StoreApiExtensions\CartItemExtras\Api\CartItemExtrasStoreApiExtender;
use App\Features\Cart\StoreApiExtensions\CartItemExtras\CartItemExtrasService;
use App\Features\Cart\StoreApiExtensions\CartResponseOptimizer\CartResponseOptimizer;

class CartServiceProvider
{
  public function register(DIContainer $container): void
  {
    if (!class_exists('WooCommerce')) {
      return;
    }

    // --- Sub-Feature: Free Shipping Threshold ---
    $container->register('free_shipping_threshold_api_extender', function ($c) {
      return new FreeShippingThresholdStoreApiExtender();
    });
    $container->register('free_shipping_threshold_service', function ($c) {
      return new FreeShippingThresholdService(
        $c->get('store_api_registry'),
        $c->get('free_shipping_threshold_api_extender')
      );
    });

    // --- Sub-Feature: Cart Item Extras ---
    $container->register('cart_item_extras_api_extender', function ($c) {
      return new CartItemExtrasStoreApiExtender();
    });
    $container->register('cart_item_extras_service', function ($c) {
      return new CartItemExtrasService(
        $c->get('store_api_registry'),
        $c->get('cart_item_extras_api_extender')
      );
    });

    // --- Sub-Feature: Response Optimization ---
    $container->register('cart_response_optimizer', function ($c) {
      return new CartResponseOptimizer();
    });
  }
}
