<?php

namespace App\Features\Promotions\PaymentMethodDiscount;

use App\Shared\Logger\LoggerInterface;
use WC_Coupon;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Automatically applies a virtual discount coupon when specific payment methods are selected.
 */
class PaymentMethodDiscountService
{
  private const DEFAULT_TARGET_METHOD = 'bacs';

  // A generic internal code for the virtual coupon. It will show up as this in the UI.
  private const VIRTUAL_COUPON_CODE = 'havale_indirimi';

  private LoggerInterface $logger;

  /**
   * Internal flag to prevent infinite recursion during calculate_totals
   */
  private static bool $isUpdating = false;

  public function __construct(LoggerInterface $logger)
  {
    $this->logger = $logger;

    // 1. Hook to intercept coupon lookup and create it in memory
    add_filter('woocommerce_get_shop_coupon_data', [$this, 'generateVirtualCoupon'], 10, 2);

    // 2. Hook into the calculation lifecycle to apply/remove automatically
    add_action('woocommerce_before_calculate_totals', [$this, 'handlePaymentMethodDiscount'], 20, 1);

    // 3. Filter: Determine if the coupon is valid in the current context
    add_filter('woocommerce_coupon_is_valid', [$this, 'validateCouponContext'], 10, 2);
  }

  /**
   * Helper to get configuration with filters.
   */
  private function getConfig(): array
  {
    $defaults = [
      'is_enabled' => function_exists('get_field') ? get_field('enable_payment_method_discount', 'option') : false,
      'type'       => function_exists('get_field') ? (get_field('bacs_discount_type', 'option') ?: 'percent') : 'percent',
      'amount'     => function_exists('get_field') ? (float) get_field('bacs_discount_amount', 'option') : 0,
      'target_method' => apply_filters('ecommerce_core_payment_method_discount_target_method', self::DEFAULT_TARGET_METHOD)
    ];

    return apply_filters('ecommerce_core_payment_method_discount_config', $defaults);
  }

  /**
   * Generates the Virtual Coupon data on the fly based on ACF Settings.
   */
  public function generateVirtualCoupon($data, string $code)
  {
    // Only intercept our specific virtual coupon code
    if (strcasecmp($code, self::VIRTUAL_COUPON_CODE) !== 0) {
      return $data;
    }

    // Master Kill-Switch
    if (!apply_filters('ecommerce_core_enable_payment_method_discount', true)) {
      return false;
    }

    $config = $this->getConfig();

    // Check if feature is active
    if (!$config['is_enabled']) {
      return false;
    }

    if ($config['amount'] <= 0) {
      return false;
    }

    // Return the virtual coupon configuration array
    return [
      'id' => 0, // 0 indicates it's virtual/not in the DB
      'code' => self::VIRTUAL_COUPON_CODE,
      'amount' => $config['amount'],
      'discount_type' => $config['type'], // 'percent' or 'fixed_cart'
      'description' => 'Havale/EFT İndirimi',
      'usage_limit' => 0,
      'individual_use' => false,
      'free_shipping' => false,
    ];
  }

  /**
   * Automatically adds/removes the coupon based on the detected payment method.
   */
  public function handlePaymentMethodDiscount($cart): void
  {
    if (is_admin() && !defined('DOING_AJAX')) return;
    if (!$cart instanceof \WC_Cart || self::$isUpdating || $cart->is_empty()) return;

    // Master Kill-Switch for Auto-Application
    if (!apply_filters('ecommerce_core_enable_payment_method_discount_auto_apply', true)) return;

    $config = $this->getConfig();
    $chosenMethod = $this->getChosenPaymentMethod();
    $hasCoupon = $cart->has_discount(self::VIRTUAL_COUPON_CODE);

    // Logic: If feature is disabled OR method is NOT BACS -> Remove coupon
    if (!$config['is_enabled'] || $chosenMethod !== $config['target_method']) {
      if ($hasCoupon) {
        self::$isUpdating = true;
        $cart->remove_coupon(self::VIRTUAL_COUPON_CODE);
        self::$isUpdating = false;
      }
      return;
    }

    // Logic: If enabled and method is BACS -> Apply coupon
    if ($config['is_enabled'] && $chosenMethod === $config['target_method']) {
      if (!$hasCoupon) {
        self::$isUpdating = true;
        $result = $cart->apply_coupon(self::VIRTUAL_COUPON_CODE);

        if ($result !== true) {
          $this->logger->warning('PaymentMethodDiscount: Failed to apply virtual coupon.', ['code' => self::VIRTUAL_COUPON_CODE]);
        }

        self::$isUpdating = false;
      }
    }
  }

  /**
   * Ensures the coupon cannot be manually manipulated by users if conditions aren't met.
   */
  public function validateCouponContext(bool $valid, WC_Coupon $coupon): bool
  {
    if (strcasecmp($coupon->get_code(), self::VIRTUAL_COUPON_CODE) !== 0) {
      return $valid;
    }

    $config = $this->getConfig();

    if (!$config['is_enabled']) {
      return false;
    }

    $chosenMethod = $this->getChosenPaymentMethod();

    if ($chosenMethod === $config['target_method']) {
      return true;
    }

    return false;
  }

  /**
   * Robustly resolves the payment method across Store API and Classic contexts.
   */
  private function getChosenPaymentMethod(): string
  {
    $method = '';

    // 1. Look directly in the REST API payload (Store API Checkout PUT request)
    if (defined('REST_REQUEST') && REST_REQUEST) {
      $json = file_get_contents('php://input');
      $requestData = json_decode($json, true);
      if (isset($requestData['payment_method'])) {
        return sanitize_text_field($requestData['payment_method']);
      }
    }

    // 2. Fallback to session draft order
    if (function_exists('WC') && WC()->session) {
      $draftOrderId = WC()->session->get('store_api_draft_order');
      if ($draftOrderId) {
        $order = wc_get_order($draftOrderId);
        if ($order) {
          $method = $order->get_payment_method();
        }
      }
    }

    // 3. Fallback to standard session variable
    if (empty($method) && function_exists('WC') && WC()->session) {
      $method = WC()->session->get('chosen_payment_method');
    }

    return (string) $method;
  }
}
