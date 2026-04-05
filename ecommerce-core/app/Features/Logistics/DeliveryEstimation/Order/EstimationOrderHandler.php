<?php

namespace App\Features\Logistics\DeliveryEstimation\Order;

use App\Features\Logistics\DeliveryEstimation\Domain\EstimationLogic;
use WC_Order;

if (!defined('ABSPATH')) {
  exit;
}

/**
 * Handles saving the delivery estimation snapshot to the order metadata upon creation.
 */
class EstimationOrderHandler
{
  private EstimationLogic $logic;

  public function __construct(EstimationLogic $logic)
  {
    $this->logic = $logic;

    // Hook into Order Processing (Both Classic and Store API)
    add_action('woocommerce_checkout_order_processed', [$this, 'saveEstimationToOrder'], 10, 1);
    add_action('woocommerce_store_api_checkout_order_processed', [$this, 'saveEstimationToOrder'], 10, 1);
  }

  /**
   * Calculates and persists the delivery estimate to the order meta.
   */
  public function saveEstimationToOrder($orderArg): void
  {
    $order = is_object($orderArg) ? $orderArg : wc_get_order($orderArg);
    if (!$order) return;

    if (!apply_filters('ecommerce_core_save_delivery_estimation_to_order', true, $order)) {
      return;
    }

    $maxMinProc = 0;
    $maxMaxProc = 0;

    foreach ($order->get_items() as $item) {
      $productId = $item->get_variation_id() ?: $item->get_product_id();
      $proc = $this->logic->getProductProcessingTime($productId);

      $maxMinProc = max($maxMinProc, $proc['min']);
      $maxMaxProc = max($maxMaxProc, $proc['max']);
    }

    $chosenMethod = null;
    $shipping_methods = $order->get_shipping_methods();
    $shipping_method = reset($shipping_methods);

    if ($shipping_method) {
      $chosenMethod = $shipping_method->get_method_id() . ':' . $shipping_method->get_instance_id();
    }

    $transit = $this->logic->getTransitTime($chosenMethod);

    $estimate = $this->logic->formatEstimate(
      $maxMinProc + $transit['min'],
      $maxMaxProc + $transit['max']
    );

    $order->update_meta_data('_expected_delivery_display', $estimate['display_string']);
    $order->update_meta_data('_expected_delivery_min_days', $estimate['min_days']);
    $order->update_meta_data('_expected_delivery_max_days', $estimate['max_days']);
    $order->update_meta_data('_expected_delivery_min_date', $estimate['min_date']);
    $order->update_meta_data('_expected_delivery_max_date', $estimate['max_date']);

    $order->save();

    do_action('ecommerce_core_saved_delivery_estimation', $order, $estimate);
  }
}
