<?php

namespace App\Features\Checkout\StoreApiExtensions\AdditionalBillingInfo;

use App\Shared\Api\WCStoreApi\StoreApiRegistry;
use App\Features\Checkout\StoreApiExtensions\AdditionalBillingInfo\Api\AdditionalBillingInfoStoreApiExtender;
use App\Features\Checkout\StoreApiExtensions\AdditionalBillingInfo\AdditionalBillingInfoHandler;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

class AdditionalBillingInfoService
{
  private StoreApiRegistry $registry;
  private AdditionalBillingInfoStoreApiExtender $extender;
  private AdditionalBillingInfoHandler $handler;

  public function __construct(
    StoreApiRegistry $registry,
    AdditionalBillingInfoStoreApiExtender $extender,
    AdditionalBillingInfoHandler $handler
  ) {
    $this->registry = $registry;
    $this->extender = $extender;
    $this->handler = $handler;

    $this->registry->register('additional_billing_info', $this->extender);
    $this->registerHooks();
  }

  private function registerHooks(): void
  {
    // 1. Clear Data on Login
    // Overwrites session by clearing it, forcing getEffectiveData to read User Meta
    add_action('wp_login', [$this->handler, 'clearDataFromSession']);

    // 2. Capture data from Store API and save to Session
    add_action('woocommerce_store_api_cart_update_customer_from_request', [$this->handler, 'updateSessionFromApiRequest'], 10, 2);
    add_action('woocommerce_store_api_checkout_update_order_from_request', [$this->handler, 'updateSessionFromApiRequest'], 10, 2);

    // 3. Validate data before order processing
    add_action('woocommerce_store_api_validate_checkout_order', [$this->handler, 'validateCheckout'], 10, 2);

    // 4. Save data from Session to the Order Object
    add_action('woocommerce_store_api_checkout_update_order_meta', [$this->handler, 'saveFieldsToOrder'], 10, 1);

    // 5. Sync Order Data to User Profile
    add_action('woocommerce_checkout_order_processed', [$this->handler, 'syncUserMetaFromOrder'], 10, 1);
    add_action('woocommerce_store_api_checkout_order_processed', [$this->handler, 'syncUserMetaFromOrder'], 10, 1);

    // 6. Clear Data on Logout
    add_action('wp_logout', [$this->handler, 'clearDataFromSession']);
  }
}
