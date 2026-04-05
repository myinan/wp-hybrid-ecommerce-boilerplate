<?php

namespace App\Features\MailingConsent;

use App\Shared\Api\WCStoreApi\StoreApiRegistry;
use App\Features\MailingConsent\Api\MailingConsentStoreApiExtender;
use App\Features\MailingConsent\Api\MailingConsentHandler;

if (!defined('ABSPATH')) {
  exit;
}

class MailingConsentService
{
  public function __construct(
    StoreApiRegistry $registry,
    MailingConsentStoreApiExtender $extender,
    MailingConsentHandler $handler
  ) {
    // 1. Register the API Schema Extension
    $registry->register('mailing_consent', $extender);

    // 2. Hook into Store API Checkout processing
    // This hook runs when the order is being created/updated from the REST request
    add_action('woocommerce_store_api_checkout_update_order_from_request', [$handler, 'handleStoreApiCheckout'], 10, 2);

    // 3. Register a custom action for our AuthController to use
    add_action('ecommerce_theme_user_register_consent', [$handler, 'handleUserRegistration'], 10, 2);
  }
}
