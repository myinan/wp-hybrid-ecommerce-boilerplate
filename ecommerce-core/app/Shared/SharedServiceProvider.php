<?php

namespace App\Shared;

use App\Core\DI\DIContainer;

use App\Shared\Cache\Utils\TemplateCacheService;

use App\Shared\Api\WCStoreApi\StoreApiRegistry;

use App\Shared\Session\GuestSessionManager;

use App\Shared\Api\Response\ApiResponseBuilder;

use App\Shared\Lang\LanguageManager\LanguageConfig;
use App\Shared\Lang\LanguageManager\LanguageManager;
use App\Shared\Lang\LanguageManager\LanguageManagerInterface;
use App\Shared\Lang\LanguageManager\Detector\CookieDetector;
use App\Shared\Lang\LanguageManager\Detector\UrlParameterDetector;
use App\Shared\Lang\DataTranslator;

use App\Shared\Lang\StaticTranslator\StaticTranslator;
use App\Shared\Lang\StaticTranslator\StaticTranslatorInterface;

use App\Shared\Mail\Email\EmailFactory;
use App\Shared\Mail\MailerInterface;
use App\Shared\Mail\WpMailMailer;
use App\Shared\Mail\SmtpConfigurator;

use App\Shared\Cache\CacheInterface;
use App\Shared\Cache\ThemeCacheManager;
use App\Shared\Cache\Strategies\TransientStorageStrategy;
use App\Shared\Cache\Strategies\ObjectCacheStorageStrategy;

use App\Shared\Asset\AssetManager;

use App\Shared\Ajax\AjaxRegistry;

use App\Shared\Payment\PaymentGatewayManager;

use App\Shared\Logger\LoggerInterface;
use App\Shared\Logger\LoggerService;

class SharedServiceProvider
{
  public function register(DIContainer $container): void
  {
    // --- Logger Service ---
    // Registered first as it has no dependencies and might be used by others
    $container->register(LoggerInterface::class, function ($c) {
      return new LoggerService();
    });

    $container->register('logger', function ($c) {
      return $c->get(LoggerInterface::class);
    });

    // 1. Bind the LanguageManagerInterface to its concrete implementation.
    $container->register(LanguageManagerInterface::class, function ($c) {
      $isActive = defined('LANGUAGE_MANAGER_ACTIVE') && LANGUAGE_MANAGER_ACTIVE === true;
      $defaultLanguage = defined('DEFAULT_LANGUAGE') ? DEFAULT_LANGUAGE : 'tr';

      $supported = defined('SUPPORTED_LANGUAGES') ? unserialize(SUPPORTED_LANGUAGES) : [$defaultLanguage];
      $supportedLanguages = is_array($supported) ? $supported : [$defaultLanguage];

      $names = defined('LANGUAGE_NAMES') ? unserialize(LANGUAGE_NAMES) : [$defaultLanguage => 'Default'];
      $languageNames = is_array($names) ? $names : [$defaultLanguage => 'Default'];

      // Deserialize the Locale Map
      $map = defined('LOCALE_MAP') ? unserialize(LOCALE_MAP) : [$defaultLanguage => 'tr_TR'];
      $localeMap = is_array($map) ? $map : [$defaultLanguage => 'tr_TR'];

      // Filter: Allow themes to override language configuration on the fly
      $supportedLanguages = apply_filters('ecommerce_core_supported_languages', $supportedLanguages);
      $languageNames      = apply_filters('ecommerce_core_language_names', $languageNames);
      $localeMap          = apply_filters('ecommerce_core_locale_map', $localeMap);

      $config = new LanguageConfig(
        $isActive,
        $supportedLanguages,
        $defaultLanguage,
        $languageNames,
        $localeMap
      );

      // This array defines the priority of language detection.
      $detectors = [
        new UrlParameterDetector(), // Priority 1: Check the URL query parameter first.
        new CookieDetector(),       // Priority 2: Fallback to the user's preference cookie.
      ];

      // Filter: Allow themes to inject custom detectors (e.g. GeoIP)
      $detectors = apply_filters('ecommerce_core_language_detectors', $detectors);

      return new LanguageManager($config, $detectors);
    });

    // 2. Create a convenient string alias that points to the interface binding.
    $container->register('language_manager', function ($c) {
      return $c->get(LanguageManagerInterface::class);
    });


    // 1. Bind the StaticTranslatorInterface to its concrete implementation.
    $container->register(StaticTranslatorInterface::class, function ($c) {
      // This correctly depends on the LanguageManagerInterface, which the container will resolve.
      return new StaticTranslator(
        $c->get(LanguageManagerInterface::class),
        $c->get('logger') // Inject Logger
      );
    });

    // 2. Create a convenient string alias.
    $container->register('static_translator', function ($c) {
      return $c->get(StaticTranslatorInterface::class);
    });

    // --- Data Translator ---
    $container->register('data_translator', function ($c) {
      return new DataTranslator($c->get(LanguageManagerInterface::class));
    });

    // Register the EmailFactory as a service
    $container->register('email_factory', function ($c) {
      return new EmailFactory();
    });

    // Bind the MailerInterface to our WpMailMailer implementation.
    $container->register(MailerInterface::class, function ($c) {
      // Allow themes to swap the concrete implementation via filter
      // The filter receives the class name string (default: WpMailMailer::class)
      $mailerClass = apply_filters('ecommerce_core_mailer_class', WpMailMailer::class);

      if (class_exists($mailerClass) && is_subclass_of($mailerClass, MailerInterface::class)) {
        return new $mailerClass($c->get('logger'));
      }

      // Fallback to default if filter returns invalid class
      return new WpMailMailer($c->get('logger'));
    });

    // Create the convenient 'mail_service' string alias.
    $container->register('mail_service', function ($c) {
      return $c->get(MailerInterface::class);
    });

    // Other services
    $container->register('smtp_configurator', function ($c) {
      return new SmtpConfigurator(
        $c->get('logger')
      );
    });

    // --- Theme Cache Manager ---
    $container->register(CacheInterface::class, function ($c) {
      $cacheRules = require ECOMMERCE_CORE_DIR . 'app/Shared/Cache/cache-rules.php';

      // Filter: Allow themes to register custom cache groups and invalidation hooks
      $cacheRules = apply_filters('ecommerce_core_cache_rules', $cacheRules);

      $languageManager = $c->get(LanguageManagerInterface::class);

      // Determine which storage strategy to use
      if (function_exists('wp_using_ext_object_cache') && wp_using_ext_object_cache()) {
        $strategy = new ObjectCacheStorageStrategy();
      } else {
        $strategy = new TransientStorageStrategy();
      }

      // Inject rules, language manager, strategy and logger
      return new ThemeCacheManager(
        $cacheRules,
        $languageManager,
        $strategy,
        $c->get('logger')
      );
    });

    // The public alias for getting the service
    $container->register('theme_cache', function ($c) {
      return $c->get(CacheInterface::class);
    });

    $container->register('store_api_registry', function ($c) {
      return new StoreApiRegistry();
    });

    // --- API RESPONSE BUILDER ---
    // Standardizes API responses to match Wordpress REST API structure and handles Custom Nonce headers.
    $container->register('api_response_builder', function ($c) {
      return new ApiResponseBuilder();
    });

    // --- GUEST SESSION MANAGER ---
    // Handles custom parallel cookie-based sessions for Wishlist/Compare/Fields
    $container->register('guest_session_manager', function ($c) {
      return new GuestSessionManager(
        $c->get('logger') // Inject Logger
      );
    });

    $container->register('ajax_registry', function ($c) {
      return new AjaxRegistry(
        $c->get('logger')
      );
    });

    $container->register('asset_manager', function ($c) {
      $manager = new AssetManager();
      $manager->setLogger($c->get('logger'));
      return $manager;
    });

    $container->register('template_cache_service', function ($c) {
      return new TemplateCacheService($c->get('theme_cache'));
    });

    // --- Payment Gateway Manager ---
    $container->register('payment_gateway_manager', function ($c) {
      return new PaymentGatewayManager();
    });
  }
}
