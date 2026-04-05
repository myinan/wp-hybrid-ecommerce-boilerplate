<?php

namespace App\Features\Promotions\FirstPurchaseDiscount\Api;

use App\Shared\Api\WCStoreApi\StoreApiExtenderBase;
use App\Features\Promotions\FirstPurchaseDiscount\FirstPurchaseDiscountService;
use App\Shared\Lang\DataTranslator;
use Automattic\WooCommerce\StoreApi\Schemas\V1\CartSchema;
use Automattic\WooCommerce\StoreApi\Schemas\V1\CheckoutSchema;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Extends the Store API Cart & Checkout endpoints to expose 
 * First Purchase Discount eligibility and marketing text.
 */
class FirstPurchaseStoreApiExtender extends StoreApiExtenderBase
{
  private FirstPurchaseDiscountService $service;
  private DataTranslator $dataTranslator;

  public function __construct(FirstPurchaseDiscountService $service, DataTranslator $dataTranslator)
  {
    parent::__construct('first_purchase_promotion');
    $this->service = $service;
    $this->dataTranslator = $dataTranslator;

    // Master Kill-Switch
    if (apply_filters('ecommerce_core_enable_first_purchase_extender', true)) {
      // We want this data available on both Cart and Checkout pages
      if (class_exists(CartSchema::class)) {
        $this->registerEndpoint(CartSchema::IDENTIFIER);
      }
      if (class_exists(CheckoutSchema::class)) {
        $this->registerEndpoint(CheckoutSchema::IDENTIFIER);
      }
    }
  }

  public function extendCartData($cart = null): array
  {
    return $this->getPromoData();
  }

  public function extendCheckoutData($checkout = null): array
  {
    return $this->getPromoData();
  }

  /**
   * Evaluates the current context and returns the promotion data.
   */
  private function getPromoData(): array
  {
    $isActive = $this->service->isFeatureEnabled();

    // If globally disabled, return minimal data
    if (!$isActive) {
      return [
        'is_active' => false,
        'percentage' => 0,
        'is_user_eligible' => false,
        'is_guest' => false,
        'promo_text' => '',
      ];
    }

    $percentage = $this->service->getDiscountPercentage();
    $isEligible = $this->service->isUserEligible();
    $isGuest = !is_user_logged_in();

    // Fetch and format the translated marketing text
    $promoTextTemplate = $this->dataTranslator->getOption('first_purchase_promo_text');
    if (empty($promoTextTemplate)) {
      $promoTextTemplate = 'Üye olun, ilk siparişinizde %s indirim kazanın!';
    }

    // Inject the percentage into the string
    $promoText = sprintf($promoTextTemplate, '%' . $percentage);

    $data = [
      'is_active' => true,
      'percentage' => $percentage,
      'is_user_eligible' => $isEligible,
      'is_guest' => $isGuest,
      'promo_text' => $promoText,
    ];

    // Append-Only Filter: Modify the response payload
    return apply_filters('ecommerce_core_first_purchase_api_data', $data);
  }

  public function extendCartSchema(): array
  {
    $schema = [
      'is_active' => [
        'description' => 'Is the first purchase discount feature globally enabled.',
        'type'        => 'boolean',
        'readonly'    => true,
      ],
      'percentage' => [
        'description' => 'The discount percentage amount.',
        'type'        => 'number',
        'readonly'    => true,
      ],
      'is_user_eligible' => [
        'description' => 'Is the current user eligible for the discount (logged in and 0 orders).',
        'type'        => 'boolean',
        'readonly'    => true,
      ],
      'is_guest' => [
        'description' => 'Is the current user a guest (used to trigger marketing banners).',
        'type'        => 'boolean',
        'readonly'    => true,
      ],
      'promo_text' => [
        'description' => 'Localized marketing text to show to guests.',
        'type'        => 'string',
        'readonly'    => true,
      ],
    ];

    return apply_filters('ecommerce_core_first_purchase_api_schema', $schema);
  }

  public function extendCheckoutSchema(): array
  {
    return $this->extendCartSchema();
  }
}
