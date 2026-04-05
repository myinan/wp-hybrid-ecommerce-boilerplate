<?php

namespace App\Features\Product\Admin\ProductBatchSorting;

use App\Shared\Ajax\AjaxRegistry;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

class ProductBatchSortingService
{
  public function __construct(
    ProductBatchSortingAdminUI $adminUI,
    ProductBatchSortingHandler $ajaxHandler,
    AjaxRegistry $ajaxRegistry
  ) {
    // Admin UI hooks register themselves in constructor
    // Register AJAX handler
    $ajaxRegistry->add($ajaxHandler);
  }
}
