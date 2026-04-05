<?php

namespace App\Features\Product\StoreApiExtensions\ProductEnrichedAttributes;

use App\Features\Product\StoreApiExtensions\ProductEnrichedAttributes\Api\EnrichedAttributesStoreApiExtender;
use App\Shared\Api\WCStoreApi\StoreApiRegistry;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Wires up the Enriched Attributes feature.
 */
class EnrichedAttributesService
{
  /**
   * Constructor.
   *
   * @param StoreApiRegistry $registry The central registry for Store API extenders.
   * @param EnrichedAttributesStoreApiExtender $extender The specific API extender for this feature.
   */
  public function __construct(StoreApiRegistry $registry, EnrichedAttributesStoreApiExtender $extender)
  {
    $registry->register('enriched_attributes', $extender);
  }
}
