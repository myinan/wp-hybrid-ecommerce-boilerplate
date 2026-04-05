<?php

namespace App\Features\Cart\StoreApiExtensions\FreeShippingThreshold;

use App\Shared\Api\WCStoreApi\StoreApiRegistry;
use App\Features\Cart\StoreApiExtensions\FreeShippingThreshold\Api\FreeShippingThresholdStoreApiExtender;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Wires up the Free Shipping Threshold feature.
 */
class FreeShippingThresholdService
{
  /**
   * Constructor.
   */
  public function __construct(StoreApiRegistry $registry, FreeShippingThresholdStoreApiExtender $extender)
  {
    $registry->register('free_shipping_threshold', $extender);
  }
}
