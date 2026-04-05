<?php

namespace App\Core;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * WooCommerce Integration & Optimization Class
 */
class OptimizeWC
{
  public function __construct()
  {
    if (!class_exists('WooCommerce')) {
      return;
    }

    // Master kill-switch filter for all WC optimizations
    if (!apply_filters('ecommerce_core_optimize_wc_enabled', true)) {
      return;
    }

    add_filter('woocommerce_order_attribution_tracking_enabled', '__return_false');
    $this->initializeHooks();
  }

  private function initializeHooks(): void
  {
    add_action('wp', [$this, 'disableWoocommerceTemplateRouting'], 5);
    add_action('wp_enqueue_scripts', [$this, 'dequeueWoocommerceAssets'], 99);
    add_action('wp_enqueue_scripts', [$this, 'removeWoocommerceJqueryDependencies'], 100);
    add_filter('woocommerce_enqueue_block_assets', [$this, 'disableWoocommerceBlockStyles']);
    add_action('wp_print_styles', [$this, 'forceRemoveWcStyles'], 999);
    add_action('widgets_init', [$this, 'removeWoocommerceWidgets'], 99);
    add_action('after_setup_theme', [$this, 'addWoocommerceSupport']);
    remove_action('wp_head', 'wc_gallery_noscript');
  }

  public function disableWoocommerceBlockStyles($assets = []): array
  {
    if (is_admin() || (defined('REST_REQUEST') && REST_REQUEST)) {
      return is_array($assets) ? $assets : [];
    }
    return [];
  }

  public function forceRemoveWcStyles(): void
  {
    if (is_admin()) return;

    global $wp_styles;
    $styleQueue = $wp_styles->queue;

    foreach ($styleQueue as $handle) {
      if (str_starts_with($handle, 'wc-') || str_starts_with($handle, 'woocommerce-')) {
        // Allow themes to specify specific WC styles they want to KEEP
        if (apply_filters("ecommerce_core_keep_wc_style_{$handle}", false)) {
          continue;
        }
        wp_dequeue_style($handle);
        wp_deregister_style($handle);
      }
    }
  }

  public function addWoocommerceSupport(): void
  {
    add_theme_support('woocommerce');
  }

  public function disableWoocommerceTemplateRouting(): void
  {
    if (!apply_filters('ecommerce_core_disable_wc_routing', true)) return;

    remove_action('template_redirect', array('WC_Template_Loader', 'init'));
    remove_action('template_redirect', array('WC_Template_Loader', 'unsupported_theme_init'));
    $this->removeWoocommerceTemplateHooks();
  }

  public function removeWoocommerceTemplateHooks(): void
  {
    // Allow themes to bypass hook removal
    if (!apply_filters('ecommerce_core_remove_wc_hooks', true)) return;

    if (is_shop() || is_product_category() || is_product_tag()) {
      remove_all_actions('woocommerce_before_main_content');
      remove_all_actions('woocommerce_after_main_content');
      remove_all_actions('woocommerce_sidebar');
      remove_all_actions('woocommerce_archive_description');
      remove_all_actions('woocommerce_before_shop_loop');
      remove_all_actions('woocommerce_after_shop_loop');
      remove_all_actions('woocommerce_shop_loop');
      remove_all_actions('woocommerce_before_shop_loop_item');
      remove_all_actions('woocommerce_before_shop_loop_item_title');
      remove_all_actions('woocommerce_shop_loop_item_title');
      remove_all_actions('woocommerce_after_shop_loop_item_title');
      remove_all_actions('woocommerce_after_shop_loop_item');
    }

    if (is_product()) {
      remove_all_actions('woocommerce_before_single_product');
      remove_all_actions('woocommerce_after_single_product');
      remove_all_actions('woocommerce_before_single_product_summary');
      remove_all_actions('woocommerce_single_product_summary');
      remove_all_actions('woocommerce_after_single_product_summary');
      remove_all_actions('woocommerce_simple_add_to_cart');
      remove_all_actions('woocommerce_grouped_add_to_cart');
      remove_all_actions('woocommerce_variable_add_to_cart');
      remove_all_actions('woocommerce_external_add_to_cart');
      remove_all_actions('woocommerce_product_tabs');
      remove_all_actions('woocommerce_product_after_tabs');
    }

    remove_all_actions('woocommerce_before_template_part');
    remove_all_actions('woocommerce_after_template_part');
  }

  public function dequeueWoocommerceAssets(): void
  {
    if (is_admin()) return;

    $stylesToRemove = apply_filters('ecommerce_core_wc_styles_to_remove', [
      'woocommerce-general',
      'woocommerce-layout',
      'woocommerce-smallscreen',
      'woocommerce_frontend_styles',
      'woocommerce-inline',
      'wc-blocks-style',
      'wc-blocks-vendors-style',
      'brands-styles'
    ]);

    foreach ($stylesToRemove as $style) {
      wp_dequeue_style($style);
      wp_deregister_style($style);
    }

    $scriptsToRemove = apply_filters('ecommerce_core_wc_scripts_to_remove', [
      'woocommerce',
      'wc-cart-fragments',
      'wc-add-to-cart',
      'wc-checkout',
      'wc-add-to-cart-variation',
      'wc-single-product',
      'wc-cart',
      'wc-chosen',
      'wc-blocks',
      'wc-blocks-registry',
      'wc-blocks-middleware',
      'wc-blocks-data-store',
      'sourcebuster-js',
      'wc-order-attribution'
    ]);

    foreach ($scriptsToRemove as $script) {
      wp_dequeue_script($script);
      wp_deregister_script($script);
    }
  }

  public function removeWoocommerceJqueryDependencies(): void
  {
    if (is_admin()) return;

    $scriptsToRemove = apply_filters('ecommerce_core_wc_jquery_scripts_to_remove', [
      'woocommerce',
      'wc-cart-fragments',
      'wc-checkout',
      'wc-add-to-cart-variation',
      'wc-single-product',
      'wc-cart',
      'wc-chosen',
      'selectWoo',
      'select2',
      'wc-select2',
    ]);

    foreach ($scriptsToRemove as $script) {
      if (wp_script_is($script, 'registered')) {
        wp_deregister_script($script);
      }
    }
  }

  public function removeWoocommerceWidgets(): void
  {
    $widgetsToUnregister = apply_filters('ecommerce_core_wc_widgets_to_unregister', [
      'WC_Widget_Cart',
      'WC_Widget_Product_Categories',
      'WC_Widget_Product_Search',
      'WC_Widget_Recent_Products',
      'WC_Widget_Recently_Viewed',
      'WC_Widget_Top_Rated_Products',
      'WC_Widget_Price_Filter',
      'WC_Widget_Layered_Nav',
      'WC_Widget_Layered_Nav_Filters',
      'WC_Widget_Rating_Filter',
      'WC_Widget_Product_Tag_Cloud'
    ]);

    foreach ($widgetsToUnregister as $widget) {
      unregister_widget($widget);
    }

    unregister_sidebar('shop-sidebar');
  }
}
