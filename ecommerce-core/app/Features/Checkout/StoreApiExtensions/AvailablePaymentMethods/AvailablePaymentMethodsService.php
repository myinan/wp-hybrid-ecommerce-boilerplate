<?php

namespace App\Features\Checkout\StoreApiExtensions\AvailablePaymentMethods;

use App\Shared\Api\WCStoreApi\StoreApiRegistry;
use App\Features\Checkout\StoreApiExtensions\AvailablePaymentMethods\Api\AvailablePaymentMethodsStoreApiExtender;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Wires up the Available Payment Methods feature.
 */
class AvailablePaymentMethodsService
{
  public function __construct(StoreApiRegistry $registry, AvailablePaymentMethodsStoreApiExtender $extender)
  {
    $registry->register('available_payment_methods', $extender);
  }
}
