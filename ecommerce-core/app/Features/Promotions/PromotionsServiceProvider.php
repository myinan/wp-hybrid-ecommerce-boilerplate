<?php

namespace App\Features\Promotions;

use App\Core\DI\DIContainer;
use App\Features\Promotions\PaymentMethodDiscount\PaymentMethodDiscountService;
use App\Features\Promotions\GiftProduct\GiftProductService;
use App\Features\Promotions\BuyXPayY\BuyXPayYService;
use App\Features\Promotions\BuyXPayY\BuyXPayYManager;
use App\Features\Promotions\BuyXPayY\Api\BuyXPayYStoreApiExtender;
use App\Features\Promotions\FirstPurchaseDiscount\FirstPurchaseDiscountService;
use App\Features\Promotions\FirstPurchaseDiscount\FirstPurchaseManager;
use App\Features\Promotions\FirstPurchaseDiscount\Api\FirstPurchaseStoreApiExtender;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Registers business logic promotions that automate cart behavior.
 */
class PromotionsServiceProvider
{
  public function register(DIContainer $container): void
  {
    // Most promotions depend on WooCommerce functionality
    if (!class_exists('WooCommerce')) {
      return;
    }

    // --- Promotion: Payment Method Discount (BACS Coupon) ---
    $container->register('payment_method_discount_promotion_service', function ($c) {
      return new PaymentMethodDiscountService(
        $c->get('logger')
      );
    });

    // --- Promotion: Gift Product ---
    $container->register('gift_product_promotion_service', function ($c) {
      return new GiftProductService(
        $c->get('logger')
      );
    });

    // --- Promotion: Buy X Pay Y ---
    // 1. Logic Service (Calculation Engine)
    $container->register('buy_x_pay_y_promotion_service', function ($c) {
      return new BuyXPayYService($c->get('logger'));
    });
    // 2. API Extender (Frontend Badges)
    $container->register('buy_x_pay_y_api_extender', function ($c) {
      return new BuyXPayYStoreApiExtender();
    });
    // 3. Manager (Wires API Extender to Registry)
    $container->register('buy_x_pay_y_manager', function ($c) {
      return new BuyXPayYManager(
        $c->get('store_api_registry'),
        $c->get('buy_x_pay_y_api_extender')
      );
    });

    // --- NEW PROMOTION: First Purchase Discount ---

    // 1. Logic Service (Virtual Coupon Engine)
    $container->register('first_purchase_discount_service', function ($c) {
      return new FirstPurchaseDiscountService(
        $c->get('logger')
      );
    });

    // 2. API Extender (Passes data to React Cart/Checkout)
    $container->register('first_purchase_api_extender', function ($c) {
      return new FirstPurchaseStoreApiExtender(
        $c->get('first_purchase_discount_service'),
        $c->get('data_translator')
      );
    });

    // 3. Manager (Registers the API Extender)
    $container->register('first_purchase_manager', function ($c) {
      // Ensure the logic service is booted so its hooks are active
      $c->get('first_purchase_discount_service');

      return new FirstPurchaseManager(
        $c->get('store_api_registry'),
        $c->get('first_purchase_api_extender')
      );
    });
  }
}
