<?php

namespace App\Features\Order\StoreApiExtensions;

use WP_REST_Response;
use App\Features\Order\StoreApiExtensions\Order\OrderExtensionService;
use App\Features\Order\StoreApiExtensions\OrderItem\OrderItemExtensionService;
use App\Shared\Logger\LoggerInterface;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Manually extends the WooCommerce Store API Order response.
 *
 * This class acts as an orchestrator. It intercepts the GET /order/{id} response,
 * validates the request context, retrieves the Order object, and delegates the
 * actual data enrichment to specific service classes.
 */
class OrderResponseExtender
{
  private OrderExtensionService $orderExtensionService;
  private OrderItemExtensionService $orderItemExtensionService;
  private LoggerInterface $logger;

  public function __construct(
    OrderExtensionService $orderExtensionService,
    OrderItemExtensionService $orderItemExtensionService,
    LoggerInterface $logger
  ) {
    $this->orderExtensionService = $orderExtensionService;
    $this->orderItemExtensionService = $orderItemExtensionService;
    $this->logger = $logger;

    // Register the hook
    add_filter('rest_request_after_callbacks', [$this, 'injectCustomFields'], 10, 3);
  }

  /**
   * Callback for the rest_request_after_callbacks filter.
   */
  public function injectCustomFields($response, $handler, $request)
  {
    // 1. Basic Validation
    if (is_wp_error($response) || !($response instanceof WP_REST_Response)) {
      return $response;
    }

    // 2. Route Check (Ensure we are on the single order endpoint)
    $route = $request->get_route();
    if (preg_match('#^/wc/store/v1/order/([\d]+)$#', $route, $matches) !== 1) {
      return $response;
    }

    // 3. Retrieve the WC_Order object
    $orderId = (int) $matches[1];
    $order = wc_get_order($orderId);

    if (!$order) {
      $this->logger->error('OrderResponseExtender: Failed to retrieve order object from ID.', [
        'order_id' => $orderId,
        'route' => $route
      ]);
      return $response;
    }

    $data = $response->get_data();

    // Delegate: Extend Top-Level Order Data
    $data = $this->orderExtensionService->extendOrderData($data, $order);

    // Delegate: Extend Order Items
    if (isset($data['items']) && is_array($data['items'])) {
      $data['items'] = $this->orderItemExtensionService->extendOrderItems($data['items'], $order);
    }

    // Final master filter for the entire modified response
    $data = apply_filters('ecommerce_core_store_api_final_order_response', $data, $order, $request);

    $response->set_data($data);
    return $response;
  }
}
