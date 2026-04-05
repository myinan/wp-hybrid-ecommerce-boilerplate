<?php

namespace App\Features\StockNotification\Domain;

if (!defined('ABSPATH')) {
  exit;
}

/**
 * Listens for WooCommerce stock status changes and schedules notification jobs.
 */
class StockChangeHandler
{
  public const ACTION_HOOK = 'ecommerce_process_stock_notifications';

  public function __construct()
  {
    // Hook into stock status changes
    add_action('woocommerce_product_set_stock_status', [$this, 'handleStockStatusChange'], 10, 3);
    add_action('woocommerce_variation_set_stock_status', [$this, 'handleStockStatusChange'], 10, 3);
  }

  /**
   * Schedules the notification job if the product becomes in stock.
   *
   * @param int    $product_id
   * @param string $status
   * @param \WC_Product $product
   */
  public function handleStockStatusChange($product_id, $status, $product): void
  {
    // Master Kill-Switch: Prevent any scheduling if disabled
    if (!apply_filters('ecommerce_core_enable_stock_notifications', true)) {
      return;
    }

    if ($status !== 'instock') {
      return;
    }

    // Determine IDs for storage lookup
    $storageProductId = $product_id;
    $storageVariationId = 0;

    if ($product->is_type('variation')) {
      $storageProductId = $product->get_parent_id();
      $storageVariationId = $product->get_id();
    }

    // Use Action Scheduler to offload the email sending
    // Check if an action is already pending for this product to prevent duplicate jobs
    if (function_exists('as_has_scheduled_action')) {
      $args = [
        'product_id' => $storageProductId,
        'variation_id' => $storageVariationId
      ];

      if (!as_has_scheduled_action(self::ACTION_HOOK, $args)) {
        as_schedule_single_action(time() + 60, self::ACTION_HOOK, $args);
      }
    }
  }
}
