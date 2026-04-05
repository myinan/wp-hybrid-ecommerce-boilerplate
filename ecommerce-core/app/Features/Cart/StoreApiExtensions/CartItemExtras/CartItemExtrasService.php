<?php

namespace App\Features\Cart\StoreApiExtensions\CartItemExtras;

use App\Shared\Api\WCStoreApi\StoreApiRegistry;
use App\Features\Cart\StoreApiExtensions\CartItemExtras\Api\CartItemExtrasStoreApiExtender;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Wires up the Cart Item Extras feature.
 */
class CartItemExtrasService
{
  public function __construct(StoreApiRegistry $registry, CartItemExtrasStoreApiExtender $extender)
  {
    $registry->register('cart_item_extras', $extender);
  }
}
