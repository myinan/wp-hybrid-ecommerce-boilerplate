<?php

namespace App\Features\StockNotification\Api;

use App\Features\StockNotification\Api\Controllers\StockNotificationController;
use App\Shared\Api\Response\ApiResponseBuilder;
use WP_REST_Server;
use WP_REST_Request;

class StockNotificationApiRegistrar
{
  private StockNotificationController $controller;
  private string $namespace;

  public function __construct(StockNotificationController $controller)
  {
    $this->controller = $controller;
    $this->namespace = defined('CUSTOM_REST_API_NAMESPACE')
      ? CUSTOM_REST_API_NAMESPACE
      : 'ecommerce-app/v1';

    add_action('rest_api_init', [$this, 'registerRoutes']);
  }

  public function registerRoutes(): void
  {
    register_rest_route($this->namespace, '/stock-notification/subscribe', [
      [
        'methods'             => WP_REST_Server::CREATABLE,
        'callback'            => [$this->controller, 'subscribe'],
        'permission_callback' => [$this, 'verifyNonce'],
        'args'                => [
          'email' => [
            'required' => true,
            'validate_callback' => function ($param) {
              return is_email($param);
            },
            'sanitize_callback' => 'sanitize_email',
          ],
          'product_id' => [
            'required' => true,
            'validate_callback' => function ($param) {
              return is_numeric($param);
            },
            'sanitize_callback' => 'absint',
          ],
          'nickname' => [
            'required' => false,
            'sanitize_callback' => 'sanitize_text_field',
          ],
          'form_load_timestamp' => [
            'required' => false, // Optional for validation logic, handled in controller
            'sanitize_callback' => 'absint',
          ]
        ]
      ],
    ]);

    // Action: Allow themes to register additional stock notification routes
    do_action('ecommerce_core_register_stock_notification_routes', $this->namespace, [$this, 'verifyNonce']);
  }

  /**
   * Verifies the 'X-WP-Nonce' header manually for public POST requests.
   */
  public function verifyNonce(WP_REST_Request $request): bool
  {
    $nonce = $request->get_header('x_wp_nonce');
    return wp_verify_nonce($nonce, ApiResponseBuilder::NONCE_ACTION);
  }
}
