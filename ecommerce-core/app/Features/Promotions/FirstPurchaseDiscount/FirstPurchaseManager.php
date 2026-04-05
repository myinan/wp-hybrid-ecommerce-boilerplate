<?php

namespace App\Features\Promotions\FirstPurchaseDiscount;

use App\Features\Promotions\FirstPurchaseDiscount\Api\FirstPurchaseStoreApiExtender;
use App\Shared\Api\WCStoreApi\StoreApiRegistry;

if (!defined('ABSPATH')) {
  exit;
}

class FirstPurchaseManager
{
  public function __construct(StoreApiRegistry $registry, FirstPurchaseStoreApiExtender $extender)
  {
    $registry->register('first_purchase_promotion', $extender);
  }
}
