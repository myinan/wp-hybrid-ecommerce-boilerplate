<?php

namespace App\Core;

use App\Core\DI\DIContainer;
use App\Core\DI\ServiceProvider;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Bootstraps the Ecommerce Core application.
 * Hooked to 'plugins_loaded' to ensure WooCommerce and other dependencies 
 * are fully loaded before we check class_exists() and register services.
 */
add_action('plugins_loaded', function () {

  // --- Service Container Bootstrap ---
  // 1. Get the single instance of our container.
  $container = DIContainer::getInstance();

  // 2. Make the container globally available.
  $GLOBALS['container'] = $container;

  // 3. Create the provider and register all services.
  (new ServiceProvider())->register($container);

  // 4. Instantiate all "hook-based" services by getting them from the container.
  // This ensures their constructors run and their actions/filters are registered.

  // Get the Language Manager early.
  $container->get('language_manager');

  // --- Core Hook-Based Services (Setup & Infrastructure) ---
  $container->get('environment_setup');
  $container->get('routing_service');
  $container->get('query_service');
  $container->get('template_service');
  $container->get('navigation_service');

  $container->get('script_localization_service');
  $container->get('enqueue_assets');
  $container->get('optimize_wp');
  $container->get('optimize_wc');
  $container->get('wp_restrictions');
  $container->get('wp_security');

  // --- Shared Hook-Based Services ---
  $container->get('smtp_configurator');
  $container->get('theme_cache');

  // --- Feature Hook-Based Services (General) ---
  $container->get('theme_colors_service');
  $container->get('theme_general_settings_service');
  $container->get('theme_sales_settings_service');
  $container->get('service_cpt_service');
  $container->get('project_cpt_service');

  // Navigation
  $container->get('menu_item_settings_service');

  // Post/Page Content
  $container->get('translated_page_title_service');
  $container->get('translated_post_title_service');
  $container->get('translated_post_excerpt_service');
  $container->get('post_banner_service');
  $container->get('page_content_layout_manager');
  $container->get('post_content_layout_manager');

  // --- Cookie Consent ---
  $container->get('cookie_consent_script_injector');

  if (is_admin()) {
    $container->get('cookie_consent_admin_service');
  }

  // --- Forms Feature ---
  $container->get('forms_api_registrar');

  // --- Stock Notification Feature ---
  $container->get('stock_notification_api_registrar');

  // --- Mailing Consent Feature ---
  $container->get('mailing_consent_service');

  // --- Feature Hook-Based Services (WooCommerce Dependent) ---
  if (class_exists('WooCommerce')) {
    // 1. Registries & API Bases
    $container->get('store_api_registry');
    $container->get('product_attribute_api_registrar');
    $container->get('product_batch_api_registrar');
    $container->get('category_api_registrar');

    // Initialize Custom Search Interceptor (Relevanssi)
    $container->get('search_interceptor');

    // Initialize Order Service (Manual Extender)
    $container->get('order_service');

    // 2. Product Enhancements
    $container->get('related_products_service');
    $container->get('enriched_attributes_service');
    $container->get('variation_attribute_mappings_service');
    $container->get('default_variation_service');
    $container->get('enriched_categories_service');
    $container->get('enriched_tags_service');
    $container->get('product_translations_service');
    $container->get('variation_gallery_service');
    $container->get('product_additional_info_service');

    // 3. Cart Enhancements
    $container->get('free_shipping_threshold_service');
    $container->get('cart_item_extras_service');
    $container->get('cart_response_optimizer');

    // 4. Checkout Enhancements
    $container->get('additional_billing_info_service');
    $container->get('available_payment_methods_service');
    $container->get('checkout_address_rules_service');

    // --- Promotions (Marketing & Business Logic) ---
    $container->get('payment_method_discount_promotion_service');
    $container->get('gift_product_promotion_service');
    $container->get('buy_x_pay_y_promotion_service');
    $container->get('buy_x_pay_y_manager');
    $container->get('first_purchase_manager');

    // --- Legal Agreements Integration ---
    $container->get('agreements_store_api_service');
    $container->get('agreements_order_handler');
    $container->get('agreements_email_service');

    // --- Logistics (Delivery & Returns) ---
    $container->get('delivery_estimation_manager');
    $container->get('return_availability_manager');
    $container->get('shipment_tracking_email_service');

    // --- Stock Notification Logic ---
    $container->get('stock_change_handler');
    $container->get('stock_notification_sender');

    // 5. Taxonomy Enhancements
    $container->get('attribute_types_service');
    $container->get('attribute_translations_service');
    $container->get('category_translations_service');
    $container->get('tag_translations_service');
    $container->get('category_gallery_service');
    $container->get('category_offcanvas_image_service');

    // 6. User / Profile Features
    $container->get('user_api_registrar');

    // 7. User Interaction Lists
    $container->get('user_interaction_lists_api_registrar');

    // 8. Featured Content & Admin UI
    if (is_admin()) {
      $container->get('featured_taxonomy_service');
      $container->get('user_role_manager_service');

      // --- Legal Texts & Agreements Admin UI ---
      $container->get('legal_texts_and_agreements_admin_service');
      $container->get('agreements_order_display_service');

      // --- Additional Billing Info Admin UI ---
      $container->get('billing_info_order_admin');
      $container->get('billing_info_user_admin');

      // --- Product Admin Features ---
      $container->get('product_batch_sorting_service');

      // --- Shipment Tracking Admin UI ---
      $container->get('shipment_tracking_admin_ui');

      // --- Forms Admin UI
      $container->get('form_submission_admin_controller');

      // --- Search Logs Admin UI
      $container->get('search_log_admin_controller');

      // --- Stock Notification Admin UI ---
      $container->get('stock_notification_admin_controller');

      // --- Mailing Consent Admin UI ---
      $container->get('mailing_consent_admin_controller');
    }

    $container->get('featured_content_api_registrar');
  }

  // --- Initialize and Register AJAX Handlers ---
  $ajaxRegistry = $container->get('ajax_registry');
  $ajaxRegistry->registerHooks();
}, 0); // Priority 0 ensures we run immediately after plugins are loaded, but before theme setup