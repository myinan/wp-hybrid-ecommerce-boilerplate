<?php

namespace App\Features\Promotions\BuyXPayY;

use App\Shared\Logger\LoggerInterface;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Promotion: Buy X Pay Y (e.g., Buy 3 Pay 2).
 * 
 * Logic:
 * 1. Gather all eligible items from the cart.
 * 2. Sort them by price (Cheapest to Expensive).
 * 3. Calculate how many items should be free based on the rule.
 * 4. Discount the cheapest items (effectively making them free).
 */
class BuyXPayYService
{
  private LoggerInterface $logger;
  private static bool $isCalculating = false;

  public function __construct(LoggerInterface $logger)
  {
    $this->logger = $logger;
    // Priority 20 to ensure standard sale prices are set first
    add_action('woocommerce_before_calculate_totals', [$this, 'applyBuyXPayYDiscount'], 20, 1);
  }

  public function applyBuyXPayYDiscount($cart): void
  {
    // 1. Guard Clauses
    if (is_admin() && !defined('DOING_AJAX')) return;
    if (!$cart instanceof \WC_Cart) return;
    if (self::$isCalculating) return; // Prevent loop within the same execution
    if ($cart->is_empty()) return;

    // Master Kill-Switch
    if (!apply_filters('ecommerce_core_enable_buy_x_pay_y_promotion', true)) {
      return;
    }

    // 2. Fetch Configuration
    if (!function_exists('get_field')) return;

    $isEnabled = get_field('enable_buy_x_pay_y', 'option');
    if (!$isEnabled) return;

    $buyX = (int) get_field('buy_x_qty', 'option');
    $payY = (int) get_field('pay_y_qty', 'option');

    if ($buyX <= $payY || $buyX <= 0 || $payY < 0) {
      return;
    }

    $eligibleCategories = get_field('buy_x_eligible_categories', 'option') ?: [];
    $eligibleProducts   = get_field('buy_x_eligible_products', 'option') ?: [];
    $isGlobalEligibility = empty($eligibleCategories) && empty($eligibleProducts);

    // 3. Identify Eligible Items (Flattened)
    $eligibleUnits = [];
    $lineItemBaselines = [];

    foreach ($cart->get_cart() as $cartItemKey => $cartItem) {
      $product = $cartItem['data'];
      $productId = $cartItem['product_id'];
      $variationId = $cartItem['variation_id'];

      $isEligible = false;

      if ($isGlobalEligibility) {
        $isEligible = true;
      } else {
        if (in_array($productId, $eligibleProducts) || ($variationId && in_array($variationId, $eligibleProducts))) {
          $isEligible = true;
        } else if (!empty($eligibleCategories)) {
          $productCats = get_the_terms($productId, 'product_cat');
          if ($productCats && !is_wp_error($productCats)) {
            foreach ($productCats as $term) {
              if (in_array($term->term_id, $eligibleCategories)) {
                $isEligible = true;
                break;
              }
            }
          }
        }
      }

      if ($isEligible) {
        // Fetch baseline from DB to avoid compounding same discount twice
        $cleanProduct = wc_get_product($variationId ?: $productId);
        if (!$cleanProduct) continue;

        $catalogPrice = (float) $cleanProduct->get_price();
        $qty = $cartItem['quantity'];

        $lineItemBaselines[$cartItemKey] = $catalogPrice;

        for ($i = 0; $i < $qty; $i++) {
          $eligibleUnits[] = [
            'price' => $catalogPrice,
            'key'   => $cartItemKey
          ];
        }
      }
    }

    $totalEligibleQty = count($eligibleUnits);

    if ($totalEligibleQty < $buyX) {
      return;
    }

    // 4. Calculate "Free" Count
    $sets = floor($totalEligibleQty / $buyX);
    $freePerSet = $buyX - $payY;
    $totalFreeCount = (int) ($sets * $freePerSet);

    if ($totalFreeCount <= 0) return;

    // 5. Sort Units by Price (Ascending)
    usort($eligibleUnits, function ($a, $b) {
      if (abs($a['price'] - $b['price']) < 0.0001) return 0;
      return ($a['price'] < $b['price']) ? -1 : 1;
    });

    // 6. Calculate total discount amount per cart line
    $discountsByKey = [];
    for ($i = 0; $i < $totalFreeCount; $i++) {
      $unit = $eligibleUnits[$i];
      $key = $unit['key'];
      $price = $unit['price'];

      if (!isset($discountsByKey[$key])) {
        $discountsByKey[$key] = 0.0;
      }
      $discountsByKey[$key] += $price;
    }

    // 7. Apply Discounts
    self::$isCalculating = true;

    foreach ($lineItemBaselines as $key => $catalogPrice) {
      $item = $cart->get_cart_item($key);
      if (!$item) continue;

      $qty = $item['quantity'];
      $discountForThisLine = isset($discountsByKey[$key]) ? $discountsByKey[$key] : 0.0;

      // Calculate Total Line Value
      $newTotalValue = ($catalogPrice * $qty) - $discountForThisLine;
      $newTotalValue = max(0, $newTotalValue);

      // --- ROUNDING FIX ---
      // Distribute back to unit price and round to 4 decimals for high-precision math consistency.
      // This prevents "penny" discrepancies in the tax calculation engine.
      $newUnitPrice = round($newTotalValue / $qty, 4);

      $item['data']->set_price($newUnitPrice);
    }

    self::$isCalculating = false;
  }
}
