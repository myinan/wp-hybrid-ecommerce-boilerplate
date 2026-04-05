<?php

namespace App\Features\Order;

use App\Features\Order\StoreApiExtensions\OrderResponseExtender;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Wires up the Order feature services.
 */
class OrderService
{
  /**
   * Constructor.
   *
   * @param OrderResponseExtender $extender The manual extender for Order API.
   */
  public function __construct(OrderResponseExtender $extender)
  {
    // The extender registers its hooks in its constructor.
    // Dependency injection ensures it is instantiated.
  }
}
