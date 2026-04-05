<?php

namespace App\Features\Product\ProductBatchData;

use App\Features\Product\ProductBatchData\Api\ProductBatchApiService;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Main glue service for the Product Batch Data feature.
 */
class ProductBatchDataService
{
  /**
   * Constructor.
   *
   * @param ProductBatchApiService $apiService The API service for this feature.
   */
  public function __construct(ProductBatchApiService $apiService)
  {
    // Intentionally empty. Dependency injection ensures instantiation.
    // The $apiService registers the REST routes in its own constructor.
  }
}
