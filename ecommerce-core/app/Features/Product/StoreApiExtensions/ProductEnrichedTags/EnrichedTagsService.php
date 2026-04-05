<?php

namespace App\Features\Product\StoreApiExtensions\ProductEnrichedTags;

use App\Features\Product\StoreApiExtensions\ProductEnrichedTags\Api\EnrichedTagsStoreApiExtender;
use App\Shared\Api\WCStoreApi\StoreApiRegistry;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Wires up the Enriched Tags feature.
 */
class EnrichedTagsService
{
  /**
   * Constructor.
   *
   * @param StoreApiRegistry $registry The central registry for Store API extenders.
   * @param EnrichedTagsStoreApiExtender $extender The specific API extender for this feature.
   */
  public function __construct(StoreApiRegistry $registry, EnrichedTagsStoreApiExtender $extender)
  {
    $registry->register('enriched_tags', $extender);
  }
}
