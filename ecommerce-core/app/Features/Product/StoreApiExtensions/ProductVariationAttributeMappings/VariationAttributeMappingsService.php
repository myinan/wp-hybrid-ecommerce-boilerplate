<?php

namespace App\Features\Product\StoreApiExtensions\ProductVariationAttributeMappings;

use App\Features\Product\StoreApiExtensions\ProductVariationAttributeMappings\Api\VariationAttributeMappingsStoreApiExtender;
use App\Shared\Api\WCStoreApi\StoreApiRegistry;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Wires up the Variation Attribute Mappings feature.
 */
class VariationAttributeMappingsService
{
  /**
   * Constructor.
   *
   * @param StoreApiRegistry $registry The central registry for Store API extenders.
   * @param VariationAttributeMappingsStoreApiExtender $extender The specific API extender for this feature.
   */
  public function __construct(StoreApiRegistry $registry, VariationAttributeMappingsStoreApiExtender $extender)
  {
    $registry->register('variation_attribute_mappings', $extender);
  }
}
