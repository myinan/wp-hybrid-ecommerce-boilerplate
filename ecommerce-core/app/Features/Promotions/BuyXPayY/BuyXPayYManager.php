<?php

namespace App\Features\Promotions\BuyXPayY;

use App\Features\Promotions\BuyXPayY\Api\BuyXPayYStoreApiExtender;
use App\Shared\Api\WCStoreApi\StoreApiRegistry;

if (!defined('ABSPATH')) {
  exit;
}

class BuyXPayYManager
{
  public function __construct(StoreApiRegistry $registry, BuyXPayYStoreApiExtender $extender)
  {
    $registry->register('buy_x_pay_y_promotion', $extender);
  }
}
