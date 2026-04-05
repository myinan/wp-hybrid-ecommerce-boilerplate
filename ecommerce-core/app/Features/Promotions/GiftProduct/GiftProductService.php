<?php

namespace App\Features\Promotions\GiftProduct;

use App\Shared\Logger\LoggerInterface;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Promotion: Buy Trigger Product, Get Gift Product for Free.
 */
class GiftProductService
{
  private LoggerInterface $logger;

  /**
   * Internal flag to prevent infinite loops during add_to_cart calls
   */
  private static bool $isUpdating = false;

  public function __construct(LoggerInterface $logger)
  {
    $this->logger = $logger;
    // Hook into the calculation loop.
    add_action('woocommerce_before_calculate_totals', [$this, 'syncGiftProduct'], 10, 1);
  }

  /**
   * Synchronizes the presence and price of the gift product based on Theme Settings.
   */
  public function syncGiftProduct($cart): void
  {
    if (is_admin() && !defined('DOING_AJAX')) return;
    if (!$cart instanceof \WC_Cart || self::$isUpdating || $cart->is_empty()) return;

    // Master Kill-Switch
    if (!apply_filters('ecommerce_core_enable_gift_product_promotion', true)) return;

    // 1. Fetch dynamic settings
    $config = [
      'is_enabled' => function_exists('get_field') ? get_field('enable_gift_product', 'option') : false,
      'trigger_id' => function_exists('get_field') ? (int) get_field('gift_trigger_product', 'option') : 0,
      'gift_id'    => function_exists('get_field') ? (int) get_field('gift_awarded_product', 'option') : 0,
    ];

    // Filter: Allow overriding config (e.g. hardcoding IDs)
    $config = apply_filters('ecommerce_core_gift_product_config', $config);

    if (!$config['is_enabled']) return;

    $triggerId = $config['trigger_id'];
    $giftId    = $config['gift_id'];

    // Early exit if IDs are not configured
    if (!$triggerId || !$giftId) return;

    // Validation: Ensure products actually exist
    $triggerProduct = wc_get_product($triggerId);
    $giftProduct = wc_get_product($giftId);

    if (!$triggerProduct || !$giftProduct) {
      // Only log this once per request to avoid flooding
      if ($config['is_enabled']) {
        $this->logger->warning('GiftProductService: Trigger or Gift product ID not found.', [
          'trigger_id' => $triggerId,
          'gift_id' => $giftId
        ]);
      }
      return;
    }

    $triggerCartKey = '';
    $giftCartKey    = '';

    // 2. Scan the cart to find both products
    foreach ($cart->get_cart() as $cartItemKey => $cartItem) {
      $productId = $cartItem['product_id'];
      $variationId = $cartItem['variation_id']; // Also check variation ID if trigger is a variation

      // Check for trigger (Simple or Variation)
      if ($productId === $triggerId || ($variationId && $variationId === $triggerId)) {
        $triggerCartKey = $cartItemKey;
      }

      // Identify the gift item using the custom 'is_gifted_item' flag
      if ($productId === $giftId && isset($cartItem['is_gifted_item'])) {
        $giftCartKey = $cartItemKey;
      }
    }

    $hasTrigger = !empty($triggerCartKey);
    $hasGift    = !empty($giftCartKey);

    // Filter: Allow custom eligibility logic (e.g. check cart total, user role)
    // If this returns false, we treat it as if the trigger is missing
    $isEligible = apply_filters('ecommerce_core_gift_product_is_eligible', $hasTrigger, $cart);

    // 3. Cleanup Logic: If feature is OFF or Trigger is GONE (or ineligible) -> Remove Gift
    if (!$isEligible) {
      if ($hasGift) {
        self::$isUpdating = true;
        $cart->remove_cart_item($giftCartKey);
        self::$isUpdating = false;
      }
      return;
    }

    // 4. Application Logic: If Trigger EXISTS and Eligible but Gift is MISSING -> Add Gift
    if ($isEligible && !$hasGift) {
      self::$isUpdating = true;
      // Add product with custom data key for identification
      try {
        $cart->add_to_cart($giftId, 1, 0, [], ['is_gifted_item' => true]);
      } catch (\Exception $e) {
        $this->logger->error('GiftProductService: Failed to add gift to cart.', ['error' => $e->getMessage()]);
      }
      self::$isUpdating = false;
      return;
    }

    // 5. Price Logic: If Gift exists, ensure price is 0
    if ($hasGift) {
      $giftItem = $cart->get_cart()[$giftCartKey];
      // Clone to avoid cache poisoning
      if ($giftItem['data'] instanceof \WC_Product) {
        $clonedGift = clone $giftItem['data'];
        $clonedGift->set_price(0);
        $cart->cart_contents[$giftCartKey]['data'] = $clonedGift;
      }
    }
  }
}
