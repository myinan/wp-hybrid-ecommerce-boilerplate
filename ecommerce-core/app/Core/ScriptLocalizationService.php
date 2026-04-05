<?php

namespace App\Core;

use App\Shared\Lang\LanguageManager\LanguageManagerInterface;
use App\Shared\Lang\StaticTranslator\StaticTranslatorInterface;
use App\Shared\Lang\DataTranslator;
use App\Shared\Cache\Utils\TemplateCacheService;
use App\Shared\Api\Response\ApiResponseBuilder;
use App\Shared\Payment\PaymentGatewayManager;
use App\Shared\Logger\LoggerInterface;

/**
 * Handles the localization of variables for frontend scripts.
 * Its single responsibility is to gather all necessary PHP data (URLs, Nonces, Translations)
 * and make it available to JavaScript via the window object.
 */
class ScriptLocalizationService
{
  private LanguageManagerInterface $languageManager;
  private StaticTranslatorInterface $staticTranslator;
  private DataTranslator $dataTranslator; // Injected
  private TemplateCacheService $templateCache;
  private PaymentGatewayManager $paymentManager;
  private LoggerInterface $logger;

  /**
   * Injects services needed to gather data for localization.
   * Uses TemplateCacheService to efficiently look up page URLs without repetitive DB hits.
   */
  public function __construct(
    LanguageManagerInterface $languageManager,
    StaticTranslatorInterface $staticTranslator,
    DataTranslator $dataTranslator,
    TemplateCacheService $templateCache,
    PaymentGatewayManager $paymentManager,
    LoggerInterface $logger
  ) {
    $this->languageManager = $languageManager;
    $this->staticTranslator = $staticTranslator;
    $this->dataTranslator = $dataTranslator;
    $this->templateCache = $templateCache;
    $this->paymentManager = $paymentManager;
    $this->logger = $logger;

    // Register the hooks to localize variables.
    add_action('wp_enqueue_scripts', [$this, 'localizeCommonVariables'], 20);
    // Hook for global ecommerce-related variables (e.g., for cart panel, shipping zones)
    add_action('wp_enqueue_scripts', [$this, 'localizeEcommerceVariables'], 21);
  }

  /**
   * Gathers all data and localizes it for the main script.
   */
  public function localizeCommonVariables(): void
  {
    $currentLang = $this->languageManager->getCurrentLanguageCode();
    $defaultLang = $this->languageManager->getDefaultLanguageCode();

    $isWooActive = class_exists('WooCommerce');

    $wcStoreApiBase = $isWooActive ? '/wp-json/wc/store/v1' : '';
    // Store API uses its own specific nonce action 'wc_store_api'
    $wcStoreApiNonce = $isWooActive ? wp_create_nonce('wc_store_api') : '';

    // Dynamic URL Definitions
    $shopPageUrl = $isWooActive ? get_permalink(wc_get_page_id('shop')) : site_url('/');
    $cartPageUrl = $isWooActive ? wc_get_cart_url() : '/cart';
    $checkoutPageUrl = $isWooActive ? wc_get_checkout_url() : '/checkout';
    $myAccountPageUrl = $isWooActive ? wc_get_page_permalink('myaccount') : site_url('/my-account');
    // Uses standard WC endpoint structure to find the 'Order received' base URL
    $orderPageUrl = $isWooActive ? wc_get_endpoint_url('order-received', '', $checkoutPageUrl) : site_url('/order');

    // Find Login Page URL dynamically
    $loginPageId = $this->templateCache->getPageIdByTemplate('app/templates/user/login.php');
    $loginPageUrl = $loginPageId ? get_permalink($loginPageId) : wp_login_url();

    // Find Forgot Password Page URL dynamically
    $forgotPageId = $this->templateCache->getPageIdByTemplate('app/templates/user/forgot-password.php');
    $forgotPasswordUrl = $forgotPageId ? get_permalink($forgotPageId) : '#';

    // Find Contact Page URL dynamically by looking for the specific page template
    $contactPageId = $this->templateCache->getPageIdByTemplate('app/templates/contact.php');
    $contactPageUrl = $contactPageId ? get_permalink($contactPageId) : site_url('/contact');

    // Find Wishlist Page URL dynamically
    $wishlistPageId = $this->templateCache->getPageIdByTemplate('app/templates/ecommerce/wishlist/wishlist.php');
    $wishlistPageUrl = $wishlistPageId ? get_permalink($wishlistPageId) : site_url('/wishlist');

    // Find Compare Page URL dynamically
    $comparePageId = $this->templateCache->getPageIdByTemplate('app/templates/ecommerce/compare/compare.php');
    $comparePageUrl = $comparePageId ? get_permalink($comparePageId) : site_url('/compare');

    // Find Membership Agreement Page URL dynamically
    $membershipId = $this->templateCache->getPageIdByTemplate('app/templates/legal/membership-agreement.php');
    $membershipUrl = $membershipId ? get_permalink($membershipId) : '#';

    // --- SYSTEM TAGS ---
    // Resolve ID for 'yeni-gelenler' tag globally
    $newArrivalsTagId = 0;
    if ($isWooActive) {
      $term = get_term_by('slug', 'yeni-gelenler', 'product_tag');
      if ($term && !is_wp_error($term)) {
        $newArrivalsTagId = $term->term_id;
      }
    }

    // --- Cookie Consent Data ---
    $cookieBannerText = $this->dataTranslator->getOption('cookie_banner_text');

    // FIX: Retrieve ID and convert to Permalink
    $cookiePolicyVal = function_exists('get_field') ? get_field('cookie_policy_page_link', 'option') : '';
    $cookiePolicyLink = '';

    if (is_numeric($cookiePolicyVal)) {
      // If ID (standard for post_object return_format: id)
      $cookiePolicyLink = get_permalink((int)$cookiePolicyVal);
    } else if (is_string($cookiePolicyVal) && !empty($cookiePolicyVal)) {
      // If it's already a URL (legacy fallback)
      $cookiePolicyLink = $cookiePolicyVal;
    }

    // --- Global UI Settings for React Components ---
    $uiSettings = apply_filters('ecommerce_core_ui_settings', [
      'productCard' => [
        'preferDefaultPriceOverRange' => false,
      ],
      'productGallery' => [
        'showNavigation' => false,
      ]
    ]);

    $commonVars = [
      'language' => [
        'current' => $currentLang,
        'default' => $defaultLang,
        'supported' => $this->languageManager->getSupportedLanguageCodes(),
        'names' => $this->languageManager->getLanguageNamesMap()
      ],
      'whatsappNumber' => get_field('theme_whatsapp_number', 'option'),
      'siteUrl' => site_url(),
      'shopUrl' => $shopPageUrl,
      'cartUrl' => $cartPageUrl,
      'checkoutUrl' => $checkoutPageUrl,
      'myAccountUrl' => $myAccountPageUrl,
      'loginUrl' => $loginPageUrl,
      'forgotPasswordUrl' => $forgotPasswordUrl,
      'contactUrl' => $contactPageUrl,
      'wishlistUrl' => $wishlistPageUrl,
      'compareUrl' => $comparePageUrl,
      'membershipAgreementUrl' => $membershipUrl,
      'orderPageUrl' => $orderPageUrl,
      'rootUrl' => '/wp-json',
      'ajaxUrl' => admin_url('admin-ajax.php'),
      'generalNonce' => wp_create_nonce('general_nonce'),
      'wpRestApiNonce' => wp_create_nonce(ApiResponseBuilder::NONCE_ACTION),
      'wcStoreApiNonce' => $wcStoreApiNonce,
      'authNonce' => wp_create_nonce('app_auth_nonce'),
      'themePath' => ECOMMERCE_CORE_URL, // Updated to point to plugin URL
      'wpRestApiBase' => '/wp-json/wp/v2',
      'wcRestApiBase' => $isWooActive ? rest_url('/wc/v3') : '',
      'wcStoreApiBase' => $wcStoreApiBase,
      'customRestApiBase' => defined('CUSTOM_REST_API_BASE') ? CUSTOM_REST_API_BASE : '/wp-json/ecommerce-app/v1',
      'isLoggedIn' => is_user_logged_in(),

      // Localize Payment Gateway Constants for Frontend usage (avoids magic strings in JS)
      'paymentGatewayIds' => $this->paymentManager->getGatewayIds(),

      // Pluxee logo
      'pluxeeLogoUrl' => function_exists('get_field') ? get_field('pluxee_logo', 'option') : '',

      // System Tags
      'newArrivalsTagId' => $newArrivalsTagId,

      // Feature Flags
      'enableTckn' => defined('ENABLE_TCKN_FIELD') ? ENABLE_TCKN_FIELD : true,

      // Popup Settings
      'popupImage' => get_field('theme_popup_image', 'option') ?: '',

      // Cookie Consent
      'cookieConsent' => [
        'bannerText' => $cookieBannerText ?: 'Bu internet sitesinde çerezler kullanılmaktadır.',
        'policyLink' => $cookiePolicyLink ?: '#',
      ],
      'uiSettings' => $uiSettings,
    ];

    // Allow client theme to add or override variables
    $commonVars = apply_filters('ecommerce_core_common_variables', $commonVars);

    wp_localize_script(EnqueueAssets::MAIN_JS_HANDLE, 'commonVariables', $commonVars);
  }

  /**
   * Localizes variables needed for global ecommerce components like the cart panel.
   * This is loaded on all pages where WooCommerce is active.
   */
  public function localizeEcommerceVariables(): void
  {
    // Only run if WooCommerce is active.
    if (!class_exists('WooCommerce')) {
      return;
    }

    $allStates = [];
    $allowedCountries = [];
    $trDistricts = [];

    // This block is now guaranteed to run if WooCommerce is active.
    $countries = WC()->countries;
    $allowedCountries = $countries->get_allowed_countries();

    foreach (array_keys($allowedCountries) as $countryCode) {
      $states = $countries->get_states($countryCode);
      if (!empty($states)) {
        $allStates[$countryCode] = $states;
      }
    }

    // --- START: Load Turkey-specific district data ---
    // Load districts data ONLY on the checkout and my account pages for performance.
    if ((function_exists('is_checkout') && is_checkout()) || (function_exists('is_account_page') && is_account_page())) {
      $trDistrictsPath = ECOMMERCE_CORE_DIR . 'app/Shared/Data/tr-districts.json';
      if (file_exists($trDistrictsPath)) {
        $trDistrictsJson = file_get_contents($trDistrictsPath);
        if ($trDistrictsJson === false) {
          $this->logger->error('ScriptLocalization: Failed to read tr-districts.json');
        } else {
          $trDistricts = json_decode($trDistrictsJson, true);
          if (json_last_error() !== JSON_ERROR_NONE) {
            $this->logger->error('ScriptLocalization: JSON Decode Error for tr-districts.json', ['error' => json_last_error_msg()]);
          }
        }
      } else {
        $this->logger->warning('ScriptLocalization: tr-districts.json file not found at expected path.', ['path' => $trDistrictsPath]);
      }
    }
    // --- END: Load Turkey-specific district data ---

    $checkoutFlowVars = [
      'allowedCountries' => $allowedCountries,
      'countryStates' => $allStates, // Now populated on all pages, serves as source of truth for cities
      'trDistricts' => $trDistricts, // Populated ONLY on checkout and profile pages
    ];

    // Allow client theme to add or override checkout variables
    $checkoutFlowVars = apply_filters('ecommerce_core_checkout_variables', $checkoutFlowVars);

    // Use wp_add_inline_script to add more variables without a second localize call
    wp_add_inline_script(
      EnqueueAssets::MAIN_JS_HANDLE,
      'window.checkoutFlowVariables = ' . wp_json_encode($checkoutFlowVars) . ';',
      'before'
    );
  }
}
