<?php

namespace App\Features\ProductTaxonomy\Category\Api;

use App\Features\ProductTaxonomy\Category\Api\Controllers\CategoryTreeController;
use WP_REST_Server;

if (!defined('ABSPATH')) {
  exit;
}

class CategoryApiRegistrar
{
  private CategoryTreeController $controller;
  private string $namespace;

  public function __construct(CategoryTreeController $controller)
  {
    $this->controller = $controller;
    $this->namespace = defined('CUSTOM_REST_API_NAMESPACE')
      ? CUSTOM_REST_API_NAMESPACE
      : 'ecommerce-app/v1';

    add_action('rest_api_init', [$this, 'registerRoutes']);
  }

  public function registerRoutes(): void
  {
    register_rest_route($this->namespace, '/categories/tree', [
      [
        'methods'             => WP_REST_Server::READABLE,
        'callback'            => [$this->controller, 'getTree'],
        'permission_callback' => '__return_true',
      ],
    ]);
  }
}
