<?php

namespace App\Core\Setup;

use App\Shared\Cache\Utils\TemplateCacheService;
use App\Shared\Logger\LoggerInterface;
use App\Core\TemplateLoader;

if (!defined('ABSPATH')) {
  exit;
}

class RoutingService
{
  private TemplateCacheService $templateCache;
  private LoggerInterface $logger;
  private TemplateLoader $templateLoader;

  public function __construct(
    TemplateCacheService $templateCache,
    LoggerInterface $logger,
    TemplateLoader $templateLoader
  ) {
    $this->templateCache = $templateCache;
    $this->logger = $logger;
    $this->templateLoader = $templateLoader;

    add_action('template_redirect', [$this, 'preventShopPage404'], 1);
    add_action('template_redirect', [$this, 'handleTaxonomyArchiveRedirects'], 5);
    add_action('template_redirect', [$this, 'displayComingSoonPageIfActive'], 1);
    add_action('template_redirect', [$this, 'preventDirectOrderPageAccess']);
    add_action('template_redirect', [$this, 'handleAuthPageRedirects']);
  }

  public function handleAuthPageRedirects(): void
  {
    $loginPageId = $this->templateCache->getPageIdByTemplate('app/templates/user/login.php');
    $forgotPageId = $this->templateCache->getPageIdByTemplate('app/templates/user/forgot-password.php');
    $resetPageId = $this->templateCache->getPageIdByTemplate('app/templates/user/reset-password.php');

    // Safety check: Don't error out if WooCommerce isn't active
    if (!function_exists('wc_get_page_id')) return;
    $myAccountPageId = wc_get_page_id('myaccount');

    if (!$myAccountPageId) return;

    if (is_user_logged_in()) {
      if (($loginPageId && is_page($loginPageId)) || ($forgotPageId && is_page($forgotPageId)) || ($resetPageId && is_page($resetPageId))) {
        wp_safe_redirect(get_permalink($myAccountPageId));
        exit();
      }
      return;
    }

    if (is_page($myAccountPageId) && !is_wc_endpoint_url()) {
      if ($loginPageId) {
        wp_safe_redirect(get_permalink($loginPageId));
        exit();
      } else {
        $this->logger->warning('RoutingService: Login page template not found/assigned. User stays on My Account page.');
      }
    }

    if ($resetPageId && is_page($resetPageId)) {
      if (empty($_GET['key']) || empty($_GET['login'])) {
        $target = $forgotPageId ? get_permalink($forgotPageId) : ($loginPageId ? get_permalink($loginPageId) : wp_login_url());
        wp_safe_redirect($target);
        exit();
      }
    }
  }

  public function preventDirectOrderPageAccess(): void
  {
    if (is_page_template('app/templates/ecommerce/order/order.php')) {
      if (function_exists('is_order_received_page') && !is_order_received_page()) {
        wp_safe_redirect(home_url('/'));
        exit;
      }
    }
  }

  public function preventShopPage404(): void
  {
    if (is_admin() || !is_404() || !class_exists('WooCommerce')) return;

    $shopPageId = wc_get_page_id('shop');
    if (!$shopPageId) {
      $this->logger->warning('RoutingService: Shop page ID not found in WooCommerce settings.');
      return;
    }

    $currentPath = trailingslashit(parse_url(esc_url_raw(wp_unslash($_SERVER['REQUEST_URI'])), PHP_URL_PATH));
    $shopPath = trailingslashit(parse_url(get_permalink($shopPageId), PHP_URL_PATH));

    if ($currentPath === $shopPath) {
      global $wp_query;
      status_header(200);
      $wp_query->is_404 = false;
      $wp_query->is_page = true;
      $wp_query->is_singular = true;
      $wp_query->is_shop = true;
      $wp_query->queried_object_id = $shopPageId;
      $wp_query->queried_object = get_post($shopPageId);

      $templatePath = $this->templateLoader->locateTemplate('app/templates/ecommerce/product/archive-products.php');

      if ($templatePath) {
        include($templatePath);
        exit;
      } else {
        $this->logger->error('RoutingService: Shop page template (archive-products.php) not found.');
      }
    }
  }

  public function handleTaxonomyArchiveRedirects(): void
  {
    if (!class_exists('WooCommerce') || is_shop()) return;

    $redirectUrl = null;
    $shopPageUrl = get_permalink(wc_get_page_id('shop'));
    if (!$shopPageUrl) return;

    $queriedObject = get_queried_object();
    $queryArgs = $_GET;

    // Map native taxonomies to our custom React routing parameters
    $customTaxonomyMap = apply_filters('ecommerce_core_taxonomy_redirect_map', [
      'product_cat'   => 'productCategory',
      'product_tag'   => 'productTag',
      'product_brand' => 'productBrand',
    ]);

    if ($queriedObject instanceof \WP_Term) {
      $taxonomy = $queriedObject->taxonomy;

      // 1. Check if it's a mapped taxonomy
      if (isset($customTaxonomyMap[$taxonomy])) {
        $paramKey = $customTaxonomyMap[$taxonomy];
        // Brand uses slug, Cat/Tag use ID in your React logic
        $value = ($taxonomy === 'product_brand') ? $queriedObject->slug : $queriedObject->term_id;

        $queryArgs[$paramKey] = $value;
        unset($queryArgs[$taxonomy]);
        $redirectUrl = add_query_arg($queryArgs, $shopPageUrl);
      }
      // 2. Check if it's a WooCommerce Attribute (pa_ prefix)
      elseif (strpos($taxonomy, 'pa_') === 0) {
        $attributeSlug = str_replace('pa_', '', $taxonomy);
        $queryArgs['productAttribute'] = $attributeSlug . ':' . $queriedObject->slug;
        unset($queryArgs[$taxonomy]);
        $redirectUrl = add_query_arg($queryArgs, $shopPageUrl);
      }
    }

    if ($redirectUrl) {
      wp_safe_redirect($redirectUrl, 301);
      exit();
    }
  }

  public function displayComingSoonPageIfActive(): void
  {
    if (!defined('COMING_SOON_MODE_ACTIVE') || !COMING_SOON_MODE_ACTIVE || current_user_can('edit_theme_options')) {
      return;
    }

    status_header(503);

    $templatePath = $this->templateLoader->locateTemplate('app/templates/coming-soon.php');
    if ($templatePath) {
      include($templatePath);
      exit;
    } else {
      wp_die('<h1>Coming Soon</h1><p>Our website is currently under construction. Please check back later.</p>', 'Site Under Construction', ['response' => 503]);
    }
  }
}
