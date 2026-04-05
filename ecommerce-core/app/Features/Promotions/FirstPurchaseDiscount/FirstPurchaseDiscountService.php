<?php

namespace App\Features\Promotions\FirstPurchaseDiscount;

use App\Shared\Logger\LoggerInterface;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Promotion: First Purchase Discount for Registered Users.
 * 
 * Logic:
 * 1. Checks if the feature is enabled via ACF.
 * 2. Checks if the user is logged in.
 * 3. Checks if the user has 0 previous valid orders.
 * 4. Automatically applies a "Virtual" coupon to the cart.
 */
class FirstPurchaseDiscountService
{
  // The internal code for the virtual coupon. This will appear in the API/Cart responses.
  public const COUPON_CODE = 'ilk_siparis_promosyonu';

  private LoggerInterface $logger;
  private static bool $isUpdating = false;

  public function __construct(LoggerInterface $logger)
  {
    $this->logger = $logger;

    // 1. Hook to intercept coupon lookup and create it in memory
    add_filter('woocommerce_get_shop_coupon_data', [$this, 'generateVirtualCoupon'], 10, 2);

    // 2. Hook to automatically apply or remove the coupon during cart calculations
    add_action('woocommerce_before_calculate_totals', [$this, 'handleAutoCouponApplication'], 20, 1);
  }

  /**
   * Helper: Check if the feature is globally enabled.
   */
  public function isFeatureEnabled(): bool
  {
    if (!function_exists('get_field')) {
      return false;
    }
    return (bool) get_field('enable_first_purchase_discount', 'option');
  }

  /**
   * Helper: Get the discount percentage from ACF.
   */
  public function getDiscountPercentage(): float
  {
    if (!$this->isFeatureEnabled()) {
      return 0;
    }
    return (float) get_field('first_purchase_discount_percentage', 'option');
  }

  /**
   * Core Logic: Determine if the current user is eligible.
   */
  public function isUserEligible(): bool
  {
    if (!is_user_logged_in()) {
      return false;
    }

    $userId = get_current_user_id();

    // Check if the user has any valid previous orders.
    // We include pending/on-hold so they can't place multiple "first" orders.
    // We exclude failed/cancelled so they get another chance if a payment fails.
    $orders = wc_get_orders([
      'customer_id' => $userId,
      'limit'       => 1, // We only need to know if at least 1 exists
      'return'      => 'ids',
      'status'      => ['wc-pending', 'wc-processing', 'wc-on-hold', 'wc-completed']
    ]);

    // If the array is empty, they have 0 valid orders, hence eligible.
    return empty($orders);
  }

  /**
   * Generates the Virtual Coupon data on the fly.
   * 
   * @param array|bool $data Original coupon data (usually false if not found in DB).
   * @param string $code The coupon code being looked up.
   * @return array|bool Coupon data array if valid, false if invalid.
   */
  public function generateVirtualCoupon($data, string $code)
  {
    // Only intercept our specific coupon code
    if (strcasecmp($code, self::COUPON_CODE) !== 0) {
      return $data;
    }

    // If feature is disabled or user is not eligible, the coupon is invalid
    if (!$this->isFeatureEnabled() || !$this->isUserEligible()) {
      return false;
    }

    $percentage = $this->getDiscountPercentage();
    if ($percentage <= 0) {
      return false;
    }

    // Return the virtual coupon configuration array
    return [
      'id' => 0, // 0 indicates it's virtual/not in the DB
      'code' => self::COUPON_CODE,
      'amount' => $percentage,
      'discount_type' => 'percent',
      'description' => 'İlk Sipariş İndirimi', // Fallback description
      'usage_limit' => 1,
      'individual_use' => false, // Can be used with other coupons if you want
      'free_shipping' => false,
    ];
  }

  /**
   * Automatically adds or removes the coupon from the cart based on eligibility.
   * Hooked into `woocommerce_before_calculate_totals`.
   */
  public function handleAutoCouponApplication($cart): void
  {
    if (is_admin() && !defined('DOING_AJAX')) return;
    if (!$cart instanceof \WC_Cart || self::$isUpdating || $cart->is_empty()) return;

    // Master Kill-Switch for Auto-Application
    if (!apply_filters('ecommerce_core_enable_first_purchase_auto_apply', true)) return;

    $hasCoupon = $cart->has_discount(self::COUPON_CODE);
    $isEligible = $this->isFeatureEnabled() && $this->isUserEligible();

    // Application Logic
    if ($isEligible && !$hasCoupon) {
      self::$isUpdating = true;
      $cart->apply_coupon(self::COUPON_CODE);
      self::$isUpdating = false;
    }
    // Removal Logic (e.g., they log out while items are in cart)
    elseif (!$isEligible && $hasCoupon) {
      self::$isUpdating = true;
      $cart->remove_coupon(self::COUPON_CODE);
      self::$isUpdating = false;
    }
  }
}
