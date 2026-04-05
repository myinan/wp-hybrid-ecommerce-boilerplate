<?php

namespace App\Features\FeaturedContent\Api;

use App\Features\FeaturedContent\Api\Controllers\FeaturedContentController;
use WP_REST_Server;

if (!defined('ABSPATH')) {
  exit;
}

class FeaturedContentApiRegistrar
{
  private FeaturedContentController $controller;
  private string $namespace;

  public function __construct(FeaturedContentController $controller)
  {
    $this->controller = $controller;
    $this->namespace = defined('CUSTOM_REST_API_NAMESPACE')
      ? CUSTOM_REST_API_NAMESPACE
      : 'ecommerce-app/v1';

    add_action('rest_api_init', [$this, 'registerRoutes']);
  }

  public function registerRoutes(): void
  {
    register_rest_route($this->namespace, '/featured-ids', [
      [
        'methods'             => WP_REST_Server::READABLE,
        'callback'            => [$this->controller, 'getItems'],
        'permission_callback' => '__return_true',
      ],
    ]);
  }
}
