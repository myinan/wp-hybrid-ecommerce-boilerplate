<?php

namespace App\Features\Product\StoreApiExtensions\ProductDefaultVariation;

use App\Shared\Api\WCStoreApi\StoreApiRegistry;
use App\Features\Product\StoreApiExtensions\ProductDefaultVariation\Api\DefaultVariationStoreApiExtender;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Wires up the Default Variation feature.
 */
class DefaultVariationService
{
  /**
   * Constructor.
   *
   * @param StoreApiRegistry $registry The central registry for Store API extenders.
   * @param DefaultVariationStoreApiExtender $extender The specific API extender for this feature.
   */
  public function __construct(StoreApiRegistry $registry, DefaultVariationStoreApiExtender $extender)
  {
    $registry->register('default_variation', $extender);
  }
}
