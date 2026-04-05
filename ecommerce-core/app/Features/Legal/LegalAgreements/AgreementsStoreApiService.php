<?php

namespace App\Features\Legal\LegalAgreements;

use App\Shared\Api\WCStoreApi\StoreApiRegistry;
use App\Features\Legal\LegalAgreements\Api\AgreementsStoreApiExtender;
use App\Features\Legal\LegalAgreements\Api\AgreementsValidationHandler;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Wires up all Legal Agreement logic related to the WooCommerce Store API.
 */
class AgreementsStoreApiService
{
  private AgreementsValidationHandler $validationHandler;

  public function __construct(
    StoreApiRegistry $registry,
    AgreementsStoreApiExtender $extender,
    AgreementsValidationHandler $validationHandler
  ) {
    $this->validationHandler = $validationHandler;

    // 1. Register the Extender (Data injection)
    $registry->register('legal_agreements', $extender);

    // 2. Register Validation Hook (Integrity check)
    add_action('woocommerce_store_api_validate_checkout_order', [$this->validationHandler, 'validateAgreements'], 10, 2);
  }
}
