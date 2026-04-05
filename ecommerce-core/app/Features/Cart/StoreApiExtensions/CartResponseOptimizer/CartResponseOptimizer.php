<?php

namespace App\Features\Cart\StoreApiExtensions\CartResponseOptimizer;

use WP_REST_Response;
use WP_REST_Request;

if (!defined('ABSPATH')) {
  exit;
}

/**
 * Optimizes the Cart Store API response.
 * 
 * It overwrites the standard 'cross_sells' array (which usually contains full product objects)
 * with a simple array of integer IDs. This significantly reduces the JSON payload size.
 */
class CartResponseOptimizer
{
  public function __construct()
  {
    // Run late to ensure we modify the final response
    add_filter('rest_request_after_callbacks', [$this, 'optimizeCrossSells'], 20, 3);
    add_filter('rest_request_after_callbacks', [$this, 'clearWCSessionNoticesAfterResponse'], 10, 3);
  }

  /**
   * Clears WooCommerce session notices after the cart and checkout endpoints have run.
   */
  public function clearWCSessionNoticesAfterResponse($response, $handler, $request)
  {
    if (is_wp_error($response) || !($response instanceof WP_REST_Response)) {
      return $response;
    }

    if (!apply_filters('ecommerce_core_clear_wc_session_notices', true, $request)) {
      return $response;
    }

    $route = $request->get_route();

    // Allow themes to define which endpoints get their notices cleared automatically
    $targetRoutes = apply_filters('ecommerce_core_clear_notices_routes', [
      '/wc/store/v1/cart',
      '/wc/store/v1/checkout'
    ]);

    foreach ($targetRoutes as $targetRoute) {
      if (strpos($route, $targetRoute) !== false) {
        if (function_exists('wc_clear_notices')) {
          wc_clear_notices();
        }
        break;
      }
    }

    return $response;
  }

  /**
   * Intercepts the REST response to replace cross-sell objects with IDs.
   */
  public function optimizeCrossSells($response, $handler, $request)
  {
    if (is_wp_error($response) || !($response instanceof WP_REST_Response)) {
      return $response;
    }

    if (!apply_filters('ecommerce_core_optimize_cart_cross_sells', true, $request)) {
      return $response;
    }

    // Only target the Store API Cart endpoint
    $route = $request->get_route();
    if (strpos($route, '/wc/store/v1/cart') === false) {
      return $response;
    }

    $data = $response->get_data();

    // Check if cross_sells exists and has items
    if (isset($data['cross_sells']) && is_array($data['cross_sells'])) {
      $cross_sell_ids = [];

      foreach ($data['cross_sells'] as $product_data) {
        if (isset($product_data['id'])) {
          $cross_sell_ids[] = (int) $product_data['id'];
        }
      }

      // Overwrite the property directly. 
      $data['cross_sells'] = $cross_sell_ids;

      $response->set_data($data);
    }

    return $response;
  }
}
