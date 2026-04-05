<?php

namespace App\Features\ProductTaxonomy\Attribute\Api;

use App\Features\ProductTaxonomy\Attribute\Api\Controllers\AttributeController;
use WP_REST_Server;

if (!defined('ABSPATH')) {
  exit;
}

class AttributeApiRegistrar
{
  private AttributeController $controller;
  private string $namespace;
  private string $resourceName = 'product_attributes';

  public function __construct(AttributeController $controller)
  {
    $this->controller = $controller;
    $this->namespace = defined('CUSTOM_REST_API_NAMESPACE')
      ? CUSTOM_REST_API_NAMESPACE
      : 'ecommerce-app/v1';

    add_action('rest_api_init', [$this, 'registerRoutes']);
  }

  public function registerRoutes(): void
  {
    register_rest_route($this->namespace, '/' . $this->resourceName, [
      [
        'methods'             => WP_REST_Server::READABLE,
        'callback'            => [$this->controller, 'getItems'],
        'permission_callback' => '__return_true',
        'schema'              => [$this, 'getPublicItemSchema'],
      ],
    ]);
  }

  public function getPublicItemSchema()
  {
    return [];
  }
}
