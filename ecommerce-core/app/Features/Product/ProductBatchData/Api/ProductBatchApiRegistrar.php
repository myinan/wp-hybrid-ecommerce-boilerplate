<?php

namespace App\Features\Product\ProductBatchData\Api;

use App\Features\Product\ProductBatchData\Api\Controllers\ProductBatchController;
use WP_REST_Server;

if (!defined('ABSPATH')) {
  exit;
}

class ProductBatchApiRegistrar
{
  private ProductBatchController $controller;
  private string $namespace;

  public function __construct(ProductBatchController $controller)
  {
    $this->controller = $controller;
    $this->namespace = defined('CUSTOM_REST_API_NAMESPACE')
      ? CUSTOM_REST_API_NAMESPACE
      : 'ecommerce-app/v1';

    add_action('rest_api_init', [$this, 'registerRoutes']);
  }

  public function registerRoutes(): void
  {
    register_rest_route($this->namespace, '/products/batch', [
      [
        'methods'             => WP_REST_Server::READABLE,
        'callback'            => [$this->controller, 'getItems'],
        'permission_callback' => '__return_true',
        'args'                => [
          'include' => [
            'validate_callback' => function ($param) {
              return is_string($param);
            },
            'sanitize_callback' => 'sanitize_text_field',
          ],
        ],
      ],
    ]);
  }
}
