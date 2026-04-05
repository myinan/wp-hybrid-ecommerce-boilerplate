<?php

namespace App\Features\Product\StoreApiExtensions\ProductRelated;

use App\Shared\Api\WCStoreApi\StoreApiRegistry;
use App\Features\Product\StoreApiExtensions\ProductRelated\Api\RelatedProductsStoreApiExtender;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Wires up the Related Products feature.
 * This service's constructor registers the API extender with the central registry.
 */
class RelatedProductsService
{
  /**
   * Constructor.
   *
   * @param StoreApiRegistry $registry The central registry for Store API extenders.
   * @param RelatedProductsStoreApiExtender $extender The specific API extender for this feature.
   */
  public function __construct(StoreApiRegistry $registry, RelatedProductsStoreApiExtender $extender)
  {
    $registry->register('related_products', $extender);
  }
}
