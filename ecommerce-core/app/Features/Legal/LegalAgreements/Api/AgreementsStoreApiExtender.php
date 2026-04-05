<?php

namespace App\Features\Legal\LegalAgreements\Api;

use App\Shared\Api\WCStoreApi\StoreApiExtenderBase;
use App\Shared\Lang\DataTranslator;
use App\Shared\Logger\LoggerInterface;
use Automattic\WooCommerce\StoreApi\Schemas\V1\CheckoutSchema;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Extends the Checkout API to include raw agreement templates and agreement status.
 */
class AgreementsStoreApiExtender extends StoreApiExtenderBase
{
  private DataTranslator $dataTranslator;
  private LoggerInterface $logger;

  public function __construct(DataTranslator $dataTranslator, LoggerInterface $logger)
  {
    parent::__construct('legal_agreements');
    $this->dataTranslator = $dataTranslator;
    $this->logger = $logger;

    if (class_exists(CheckoutSchema::class)) {
      $this->registerEndpoint(CheckoutSchema::IDENTIFIER);
    }
  }

  /**
   * Injects the agreement data into the checkout response.
   *
   * @param array $checkout The checkout data object.
   * @return array The extended data.
   */
  public function extendCheckoutData($checkout = null): array
  {
    $prelimTemplate = wpautop($this->dataTranslator->getOption('preliminary_info_template'));
    $salesTemplate = wpautop($this->dataTranslator->getOption('distance_sales_agreement_template'));

    if (empty($prelimTemplate)) {
      $this->logger->warning('Agreements API: Preliminary Info Template is missing in Theme Settings.');
    }
    if (empty($salesTemplate)) {
      $this->logger->warning('Agreements API: Distance Sales Agreement Template is missing in Theme Settings.');
    }

    $sellerInfo = [
      'name'    => get_field('seller_company_name', 'option') ?: '',
      'address' => get_field('seller_address', 'option') ?: '',
      'phone'   => get_field('seller_phone', 'option') ?: '',
      'email'   => get_field('seller_email', 'option') ?: '',
      'mersis'  => get_field('seller_mersis', 'option') ?: '',
    ];

    if (empty($sellerInfo['name'])) {
      $this->logger->warning('Agreements API: Seller Company Name is missing in Theme Settings.');
    }

    $sellerInfo = apply_filters('ecommerce_core_legal_agreements_seller_info', $sellerInfo);

    $data = [
      'agreed' => false,
      'templates' => [
        'preliminary_info' => $prelimTemplate ?: '',
        'distance_sales_agreement' => $salesTemplate ?: '',
      ],
      'seller_info' => $sellerInfo,
    ];

    return apply_filters('ecommerce_core_legal_agreements_api_data', $data, $checkout, $this->dataTranslator);
  }

  /**
   * Defines the schema for the injected data.
   */
  public function extendCheckoutSchema(): array
  {
    $schema = [
      'agreed' => [
        'description' => 'Indicates if the user has accepted the legal agreements.',
        'type'        => 'boolean',
        'context'     => ['view', 'edit'],
        'readonly'    => false,
      ],
      'templates' => [
        'description' => 'Raw HTML templates for legal agreements.',
        'type'        => ['object', 'null'],
        'context'     => ['view'],
        'readonly'    => true,
        'required'    => false,
        'properties'  => [
          'preliminary_info'         => ['type' => 'string'],
          'distance_sales_agreement' => ['type' => 'string'],
        ],
      ],
      'seller_info' => [
        'description' => 'Static seller information.',
        'type'        => ['object', 'null'],
        'context'     => ['view'],
        'readonly'    => true,
        'required'    => false,
        'properties'  => [
          'name'    => ['type' => 'string'],
          'address' => ['type' => 'string'],
          'phone'   => ['type' => 'string'],
          'email'   => ['type' => 'string'],
          'mersis'  => ['type' => 'string'],
        ],
      ],
    ];

    return apply_filters('ecommerce_core_legal_agreements_api_schema', $schema);
  }
}
