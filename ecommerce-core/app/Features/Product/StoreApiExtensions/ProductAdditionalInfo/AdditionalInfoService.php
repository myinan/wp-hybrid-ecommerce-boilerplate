<?php

namespace App\Features\Product\StoreApiExtensions\ProductAdditionalInfo;

use App\Features\Product\StoreApiExtensions\ProductAdditionalInfo\Api\AdditionalInfoStoreApiExtender;
use App\Shared\Api\WCStoreApi\StoreApiRegistry;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Wires up the Product Additional Info feature.
 */
class AdditionalInfoService
{
  /**
   * Constructor.
   */
  public function __construct(StoreApiRegistry $registry, AdditionalInfoStoreApiExtender $extender)
  {
    $registry->register('product_additional_info', $extender);
  }
}
