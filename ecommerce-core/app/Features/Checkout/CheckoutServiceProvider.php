<?php

namespace App\Features\Checkout;

use App\Core\DI\DIContainer;
use App\Features\Checkout\StoreApiExtensions\AdditionalBillingInfo\Api\AdditionalBillingInfoStoreApiExtender;
use App\Features\Checkout\StoreApiExtensions\AdditionalBillingInfo\AdditionalBillingInfoService;
use App\Features\Checkout\StoreApiExtensions\AdditionalBillingInfo\AdditionalBillingInfoHandler;
use App\Features\Checkout\StoreApiExtensions\AvailablePaymentMethods\Api\AvailablePaymentMethodsStoreApiExtender;
use App\Features\Checkout\StoreApiExtensions\AvailablePaymentMethods\AvailablePaymentMethodsService;
use App\Features\Checkout\AddressRules\AddressRulesService;

class CheckoutServiceProvider
{
  public function register(DIContainer $container): void
  {
    if (!class_exists('WooCommerce')) {
      return;
    }

    // --- Sub-Feature: Address Business Rules ---
    $container->register('checkout_address_rules_service', function ($c) {
      return new AddressRulesService();
    });

    // --- Sub-Feature: Additional Billing Info (TCKN / VKN) ---
    $container->register('additional_billing_info_api_extender', function ($c) {
      return new AdditionalBillingInfoStoreApiExtender(
        $c->get('additional_billing_info_repository')
      );
    });

    $container->register('additional_billing_info_handler', function ($c) {
      return new AdditionalBillingInfoHandler(
        $c->get('additional_billing_info_repository'),
        $c->get('additional_billing_info_validator'),
        $c->get('logger') // Inject Logger
      );
    });

    $container->register('additional_billing_info_service', function ($c) {
      return new AdditionalBillingInfoService(
        $c->get('store_api_registry'),
        $c->get('additional_billing_info_api_extender'),
        $c->get('additional_billing_info_handler')
      );
    });

    // --- Sub-Feature: Available Payment Gateways (Store API Extension) ---
    $container->register('available_payment_methods_api_extender', function ($c) {
      return new AvailablePaymentMethodsStoreApiExtender(
        $c->get('data_translator'),
        $c->get('payment_gateway_manager')
      );
    });

    $container->register('available_payment_methods_service', function ($c) {
      return new AvailablePaymentMethodsService(
        $c->get('store_api_registry'),
        $c->get('available_payment_methods_api_extender')
      );
    });
  }
}
