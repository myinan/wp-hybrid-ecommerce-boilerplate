<?php

namespace App\Features\Logistics\ReturnAvailability\Api;

use App\Shared\Api\WCStoreApi\StoreApiExtenderBase;
use App\Features\Logistics\ReturnAvailability\Domain\ReturnAvailabilityLogic;
use Automattic\WooCommerce\StoreApi\Schemas\V1\ProductSchema;

if (!defined('ABSPATH')) {
  exit;
}

class ReturnAvailabilityStoreApiExtender extends StoreApiExtenderBase
{
  private ReturnAvailabilityLogic $logic;

  public function __construct(ReturnAvailabilityLogic $logic)
  {
    parent::__construct('return_availability');
    $this->logic = $logic;

    if (class_exists(ProductSchema::class)) {
      $this->registerEndpoint(ProductSchema::IDENTIFIER);
    }
  }

  public function extendProductData($product): array
  {
    if (!$product instanceof \WC_Product) {
      return [];
    }

    $data = $this->logic->getReturnability($product->get_id());
    return apply_filters('ecommerce_core_return_availability_api_data', $data, $product);
  }

  public function extendProductSchema(): array
  {
    $schema = [
      'is_returnable'  => ['type' => 'boolean', 'readonly' => true],
      'days'           => ['type' => ['integer', 'null'], 'readonly' => true],
      'display_string' => ['type' => 'string', 'readonly' => true],
    ];

    return apply_filters('ecommerce_core_return_availability_api_schema', $schema);
  }
}
