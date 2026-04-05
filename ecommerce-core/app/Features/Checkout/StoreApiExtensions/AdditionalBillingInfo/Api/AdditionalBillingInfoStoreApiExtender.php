<?php

namespace App\Features\Checkout\StoreApiExtensions\AdditionalBillingInfo\Api;

use App\Shared\Api\WCStoreApi\StoreApiExtenderBase;
use App\Features\AdditionalBillingInfo\Repository\AdditionalBillingInfoRepository;
use Automattic\WooCommerce\StoreApi\Schemas\V1\CartSchema;
use Automattic\WooCommerce\StoreApi\Schemas\V1\CheckoutSchema;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Extends Store API to include Turkish Billing Fields.
 * Delegates data retrieval to the BillingInfoRepository.
 */
class AdditionalBillingInfoStoreApiExtender extends StoreApiExtenderBase
{
  private AdditionalBillingInfoRepository $repository;

  public function __construct(AdditionalBillingInfoRepository $repository)
  {
    parent::__construct('additional_billing_info');
    $this->repository = $repository;

    if (class_exists(CartSchema::class)) {
      $this->registerEndpoint(CartSchema::IDENTIFIER);
    }
    if (class_exists(CheckoutSchema::class)) {
      $this->registerEndpoint(CheckoutSchema::IDENTIFIER);
    }
  }

  public function extendCartData($cart = null): array
  {
    // Prioritizes Session > User
    $data = $this->convertKeysForFrontend($this->repository->getEffectiveData());
    return apply_filters('ecommerce_core_store_api_additional_billing_info_data', $data, $cart, 'cart');
  }

  public function extendCheckoutData($checkout = null): array
  {
    $data = $this->convertKeysForFrontend($this->repository->getEffectiveData());
    return apply_filters('ecommerce_core_store_api_additional_billing_info_data', $data, $checkout, 'checkout');
  }

  /**
   * Maps internal Repository keys to Frontend API keys.
   * Repo uses: type, tckn, vkn
   * API expects: customer_type, tckn, vkn
   */
  private function convertKeysForFrontend(array $data): array
  {
    return [
      'customer_type' => $data['type'],
      'tckn'          => $data['tckn'],
      'vkn'           => $data['vkn'],
    ];
  }

  public function extendCartSchema(): array
  {
    $schema = [
      'customer_type' => [
        'description' => 'Customer type: "individual" or "corporate"',
        'type'        => 'string',
        'enum'        => ['individual', 'corporate'],
        'context'     => ['view', 'edit'],
        'readonly'    => false,
      ],
      'tckn' => [
        'description' => 'Turkish Identity Number for individuals',
        'type'        => 'string',
        'context'     => ['view', 'edit'],
        'readonly'    => false,
      ],
      'vkn' => [
        'description' => 'Tax Identification Number for corporates',
        'type'        => 'string',
        'context'     => ['view', 'edit'],
        'readonly'    => false,
      ],
    ];

    return apply_filters('ecommerce_core_store_api_additional_billing_info_schema', $schema);
  }

  public function extendCheckoutSchema(): array
  {
    return $this->extendCartSchema();
  }
}
