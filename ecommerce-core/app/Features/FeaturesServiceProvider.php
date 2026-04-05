<?php

namespace App\Features;

use App\Core\DI\DIContainer;
use App\Features\AdditionalBillingInfo\AdditionalBillingInfoServiceProvider;
use App\Features\CPTs\CPTServiceProvider;
use App\Features\Forms\FormsServiceProvider;
use App\Features\PageContentACF\PageContentACFServiceProvider;
use App\Features\PostContentACF\PostContentACFServiceProvider;
use App\Features\Product\ProductServiceProvider;
use App\Features\Cart\CartServiceProvider;
use App\Features\Checkout\CheckoutServiceProvider;
use App\Features\ProductTaxonomy\ProductTaxonomyServiceProvider;
use App\Features\ThemeSettings\GeneralSettingsFieldsService;
use App\Features\ThemeSettings\SalesSettingsFieldsService;
use App\Features\ThemeSettings\ThemeColorsService;
use App\Features\Navigation\NavigationServiceProvider;
use App\Features\FeaturedContent\FeaturedContentServiceProvider;
use App\Features\Order\OrderService;
use App\Features\Order\StoreApiExtensions\Order\OrderExtensionService;
use App\Features\Order\StoreApiExtensions\OrderItem\OrderItemExtensionService;
use App\Features\Order\StoreApiExtensions\OrderResponseExtender;
use App\Features\Legal\LegalServiceProvider;
use App\Features\User\UserServiceProvider;
use App\Features\UserInteractionLists\UserInteractionListsServiceProvider;
use App\Features\Logistics\LogisticsServiceProvider;
use App\Features\Promotions\PromotionsServiceProvider;
use App\Features\StockNotification\StockNotificationServiceProvider;
use App\Features\CookieConsent\CookieConsentServiceProvider;
use App\Features\MailingConsent\MailingConsentServiceProvider;

/**
 * The master service provider for all theme features.
 */
class FeaturesServiceProvider
{
  /**
   * An array of domain-specific service provider classes.
   *
   * @var array
   */
  protected array $subProviders = [
    // 1. Core Feature: Additional Billing Info (Must be loaded before Checkout/User)
    AdditionalBillingInfoServiceProvider::class,

    // 2. Main Features
    ProductServiceProvider::class,
    CartServiceProvider::class,
    CheckoutServiceProvider::class,
    UserServiceProvider::class,
    UserInteractionListsServiceProvider::class,

    // 3. Other Features
    ProductTaxonomyServiceProvider::class,
    FormsServiceProvider::class,
    PageContentACFServiceProvider::class,
    PostContentACFServiceProvider::class,
    CPTServiceProvider::class,
    NavigationServiceProvider::class,
    FeaturedContentServiceProvider::class,
    LegalServiceProvider::class,
    LogisticsServiceProvider::class,
    StockNotificationServiceProvider::class,
    CookieConsentServiceProvider::class,

    // 4. Promotions (Business Logic / Marketing)
    PromotionsServiceProvider::class,

    // 5. Mailing Consent Feature
    MailingConsentServiceProvider::class,
  ];

  public function register(DIContainer $container): void
  {
    // Register Theme Colors Service as it is a dependency for General Settings
    $container->register('theme_colors_service', function ($c) {
      return new ThemeColorsService();
    });

    // --- Feature: Theme Settings ---
    $container->register('theme_general_settings_service', function ($c) {
      return new GeneralSettingsFieldsService(
        $c->get('language_manager'),
        $c->get('theme_colors_service')
      );
    });

    $container->register('theme_sales_settings_service', function ($c) {
      return new SalesSettingsFieldsService(
        $c->get('language_manager'),
        $c->get('payment_gateway_manager')
      );
    });

    // --- Feature: Order (Manual Store API Extension) ---
    if (class_exists('WooCommerce')) {

      // 1. Register Top-Level Order Extension Service
      $container->register('order_extension_service', function ($c) {
        return new OrderExtensionService(
          $c->get('data_translator'),
          $c->get('payment_gateway_manager')
        );
      });

      // 2. Register Item-Level Extension Service (with dependencies)
      $container->register('order_item_extension_service', function ($c) {
        return new OrderItemExtensionService(
          $c->get('enriched_attributes_api_extender'),
          $c->get('product_translations_api_extender')
        );
      });

      // 3. Register the Orchestrator (OrderResponseExtender)
      $container->register('order_response_extender', function ($c) {
        return new OrderResponseExtender(
          $c->get('order_extension_service'),
          $c->get('order_item_extension_service'),
          $c->get('logger') // Inject Logger
        );
      });

      // 4. Register the Main Order Service
      $container->register('order_service', function ($c) {
        return new OrderService(
          $c->get('order_response_extender')
        );
      });
    }

    // Delegate registration for complex features
    foreach ($this->subProviders as $providerClass) {
      if (class_exists($providerClass)) {
        $providerInstance = new $providerClass();
        $providerInstance->register($container);
      }
    }
  }
}
