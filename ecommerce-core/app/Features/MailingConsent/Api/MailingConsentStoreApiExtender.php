<?php

namespace App\Features\MailingConsent\Api;

use App\Shared\Api\WCStoreApi\StoreApiExtenderBase;
use Automattic\WooCommerce\StoreApi\Schemas\V1\CheckoutSchema;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

class MailingConsentStoreApiExtender extends StoreApiExtenderBase
{
  public function __construct()
  {
    parent::__construct('mailing_consent');

    if (class_exists(CheckoutSchema::class)) {
      $this->registerEndpoint(CheckoutSchema::IDENTIFIER);
    }
  }

  public function extendCheckoutData($checkout = null): array
  {
    $data = [
      'subscribed' => false,
    ];

    return apply_filters('ecommerce_core_mailing_consent_checkout_api_data', $data, $checkout);
  }

  public function extendCheckoutSchema(): array
  {
    $schema = [
      'subscribed' => [
        'description' => 'User consent for marketing emails.',
        'type'        => 'boolean',
        'context'     => ['view', 'edit'],
        'readonly'    => false,
      ],
    ];

    return apply_filters('ecommerce_core_mailing_consent_checkout_api_schema', $schema);
  }
}
