<?php

namespace App\Features\Checkout\StoreApiExtensions\AvailablePaymentMethods\Api;

use App\Shared\Api\WCStoreApi\StoreApiExtenderBase;
use App\Shared\Lang\DataTranslator;
use App\Shared\Payment\PaymentGatewayManager;
use Automattic\WooCommerce\StoreApi\Schemas\V1\CheckoutSchema;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Extends the Store API Checkout endpoint to include available payment gateways.
 * Handles BACS and generic Credit Card translation overrides.
 */
class AvailablePaymentMethodsStoreApiExtender extends StoreApiExtenderBase
{
  private DataTranslator $dataTranslator;
  private PaymentGatewayManager $paymentManager;

  public function __construct(DataTranslator $dataTranslator, PaymentGatewayManager $paymentManager)
  {
    $this->dataTranslator = $dataTranslator;
    $this->paymentManager = $paymentManager;
    parent::__construct('available_payment_methods');

    if (class_exists(CheckoutSchema::class)) {
      $this->registerEndpoint(CheckoutSchema::IDENTIFIER);
    }
  }

  /**
   * Add available payment gateways to the checkout response.
   *
   * @param object|null $checkout The checkout object.
   * @return array Data to add under the extension namespace.
   */
  public function extendCheckoutData($checkout = null): array
  {
    if (!class_exists('WooCommerce')) {
      return ['methods' => []];
    }

    $gateways = WC()->payment_gateways()->get_available_payment_gateways();
    $data = [];
    $order = 0;

    // Define which Gateway IDs are considered Credit Card providers for generic overrides
    // Allow client themes to register new providers (e.g. Garanti, YapiKredi)
    $ccProviderIds = apply_filters('ecommerce_core_cc_provider_ids', [
      $this->paymentManager::IYZICO,
      $this->paymentManager::PAYTR,
    ]);

    foreach ($gateways as $gateway) {
      $title = $gateway->get_title();
      $description = $gateway->get_description();
      $instructions = isset($gateway->instructions) ? $gateway->instructions : $gateway->get_option('instructions');

      // 1. Translation Override for BACS
      if ($gateway->id === $this->paymentManager::BACS) {
        $translatedTitle = $this->dataTranslator->getOption('bacs_title');
        $translatedDesc = $this->dataTranslator->getOption('bacs_description');
        $translatedInstr = $this->dataTranslator->getOption('bacs_instructions');

        if (!empty($translatedTitle)) $title = $translatedTitle;
        if (!empty($translatedDesc)) $description = $translatedDesc;
        if (!empty($translatedInstr)) $instructions = $translatedInstr;
      }

      // 2. Generic Credit Card Translation Override
      // This allows using the same ACF fields for any provider defined in $ccProviderIds
      if (in_array($gateway->id, $ccProviderIds, true)) {
        // Only apply the override if a translation exists. 
        // This allows them to have distinct names in admin (e.g. "PayTR CC", "Iyzico CC") 
        // but show "Credit Card" on frontend if configured.
        $translatedTitle = $this->dataTranslator->getOption('cc_payment_title');
        $translatedDesc = $this->dataTranslator->getOption('cc_payment_description');

        if (!empty($translatedTitle)) $title = $translatedTitle;
        if (!empty($translatedDesc)) $description = $translatedDesc;
      }

      // 3. Pluxee Translation Override
      if ($gateway->id === $this->paymentManager::PLUXEE) {
        $translatedTitle = $this->dataTranslator->getOption('pluxee_title');
        $translatedDesc = $this->dataTranslator->getOption('pluxee_description');

        if (!empty($translatedTitle)) $title = $translatedTitle;
        if (!empty($translatedDesc)) $description = $translatedDesc;
      }

      $data[] = [
        'id'           => $gateway->id,
        'title'        => $title,
        'description'  => $description,
        'instructions' => $instructions,
        'icon'         => $gateway->get_icon(),
        'order'        => $order++,
      ];
    }

    // Allow client theme to filter the final list of methods sent to frontend
    $data = apply_filters('ecommerce_core_available_payment_methods_data', $data, $checkout);

    return ['methods' => $data];
  }

  /**
   * Define the schema for the payment methods data.
   */
  public function extendCheckoutSchema(): array
  {
    $schema = [
      'methods' => [
        'description' => 'List of available payment gateway methods.',
        'type'        => 'array',
        'readonly'    => true,
        'items'       => [
          'type'       => 'object',
          'properties' => [
            'id'           => ['type' => 'string'],
            'title'        => ['type' => 'string'],
            'description'  => ['type' => 'string'],
            'instructions' => ['type' => ['string', 'null']],
            'icon'         => ['type' => 'string'],
            'order'        => ['type' => 'integer'],
          ],
        ],
      ],
    ];

    return apply_filters('ecommerce_core_available_payment_methods_schema', $schema);
  }
}
