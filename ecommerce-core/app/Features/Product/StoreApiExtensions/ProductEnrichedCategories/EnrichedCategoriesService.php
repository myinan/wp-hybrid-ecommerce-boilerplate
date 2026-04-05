<?php

namespace App\Features\Product\StoreApiExtensions\ProductEnrichedCategories;

use App\Features\Product\StoreApiExtensions\ProductEnrichedCategories\Api\EnrichedCategoriesStoreApiExtender;
use App\Shared\Api\WCStoreApi\StoreApiRegistry;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Wires up the Enriched Categories feature.
 */
class EnrichedCategoriesService
{
  /**
   * Constructor.
   *
   * @param StoreApiRegistry $registry The central registry for Store API extenders.
   * @param EnrichedCategoriesStoreApiExtender $extender The specific API extender for this feature.
   */
  public function __construct(StoreApiRegistry $registry, EnrichedCategoriesStoreApiExtender $extender)
  {
    $registry->register('enriched_categories', $extender);
  }
}
