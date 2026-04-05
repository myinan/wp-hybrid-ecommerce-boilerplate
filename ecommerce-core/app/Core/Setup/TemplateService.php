<?php

namespace App\Core\Setup;

use App\Core\TemplateLoader;

if (!defined('ABSPATH')) {
  exit;
}

/**
 * Handles template registrations and template file overrides via the TemplateLoader.
 */
class TemplateService
{
  private TemplateLoader $templateLoader;

  public function __construct(TemplateLoader $templateLoader)
  {
    $this->templateLoader = $templateLoader;

    // Standard Page Templates
    add_filter('template_include', [$this, 'loadPluginPageTemplate'], 99);
    add_filter('theme_page_templates', [$this, 'registerPageTemplates']);

    // Custom WooCommerce Templates
    add_action('template_redirect', [$this, 'customWoocommerceTemplateRedirect']);

    // Consolidate Archive and Single overrides into one dynamic hook
    add_filter('template_include', [$this, 'overrideCptTemplates'], 98);

    // 404 Template Override
    add_filter('404_template', [$this, 'override404Template']);
  }

  public function loadPluginPageTemplate($template)
  {
    global $post;
    if (!$post) return $template;

    $pageTemplateSlug = get_post_meta($post->ID, '_wp_page_template', true);

    if ($pageTemplateSlug && strpos($pageTemplateSlug, 'app/templates/') === 0) {
      $located = $this->templateLoader->locateTemplate($pageTemplateSlug);
      if ($located) {
        return $located;
      }
    }

    return $template;
  }

  public function registerPageTemplates(array $templates): array
  {
    $coreTemplates = [
      'app/templates/home.php' => 'Home',
      'app/templates/about.php' => 'About',
      'app/templates/user/login.php' => 'User - Login / Register',
      'app/templates/user/forgot-password.php' => 'User - Forgot Password',
      'app/templates/user/reset-password.php' => 'User - Reset Password',
      'app/templates/ecommerce/wishlist/wishlist.php' => 'Wishlist',
      'app/templates/ecommerce/compare/compare.php' => 'Compare',
      'app/templates/ecommerce/order/order.php' => 'Order Recieved',
      'app/templates/contact.php' => 'Contact',
      'app/templates/franchise.php' => 'Franchise Application',
      'app/templates/legal/seller-info.php' => 'Legal - Seller Info',
      'app/templates/legal/return-policy.php' => 'Legal - Return Policy',
      'app/templates/legal/membership-agreement.php' => 'Legal - Membership Agreement',
      'app/templates/legal/kvkk-clarification.php' => 'Legal - KVKK Clarification',
      'app/templates/legal/privacy-policy.php' => 'Legal - Privacy Policy',
      'app/templates/legal/cookie-policy.php' => 'Legal - Cookie Policy',
      'app/templates/service/archive-services.php' => 'Services Archive',
      'app/templates/project/archive-projects.php' => 'Projects Archive',
    ];

    /**
     * Filters the list of page templates registered in the WordPress Admin dropdown.
     */
    $filteredTemplates = apply_filters('ecommerce_core_page_templates', $coreTemplates);

    return array_merge($templates, $filteredTemplates);
  }

  /**
   * Consolidates all CPT and standard Post overrides.
   */
  public function overrideCptTemplates($template)
  {
    // Do not override if this is a search result page, a 404, or if it already has a custom page template assigned
    if (is_search() || is_404() || is_page_template()) {
      return $template;
    }

    $postType = get_post_type();

    // Define the default mapping of views
    $cptMap = apply_filters('ecommerce_core_cpt_template_map', [
      'post' => [
        'single'  => 'app/templates/post/single-post.php',
        'archive' => 'app/templates/post/archive-posts.php'
      ],
      'hizmet' => [
        'single'  => 'app/templates/service/single-service.php',
        'archive' => 'app/templates/service/archive-services.php'
      ],
      'proje' => [
        'single'  => 'app/templates/project/single-project.php',
        'archive' => 'app/templates/project/archive-projects.php'
      ]
    ]);

    if (!isset($cptMap[$postType])) {
      return $template;
    }

    $targetTemplatePath = '';

    if (is_singular($postType) && isset($cptMap[$postType]['single'])) {
      $targetTemplatePath = $cptMap[$postType]['single'];
    } elseif ((is_post_type_archive($postType) || (is_home() && $postType === 'post') || (is_archive() && $postType === 'post')) && isset($cptMap[$postType]['archive'])) {
      $targetTemplatePath = $cptMap[$postType]['archive'];
    }

    if (!empty($targetTemplatePath)) {
      $newTemplate = $this->templateLoader->locateTemplate($targetTemplatePath);
      if ($newTemplate) {
        return $newTemplate;
      }
    }

    return $template;
  }

  public function customWoocommerceTemplateRedirect(): void
  {
    if (!class_exists('WooCommerce')) return;

    $templateMap = apply_filters('ecommerce_core_woocommerce_template_map', [
      'app/templates/ecommerce/product/single-product.php' => ['is_product'],
      'app/templates/ecommerce/product/archive-products.php' => ['is_shop'],
      'app/templates/ecommerce/cart/cart.php' => ['is_cart'],
      'app/templates/ecommerce/checkout/checkout.php' => [fn() => is_checkout() && !is_order_received_page()],
      'app/templates/ecommerce/order/order.php' => [fn() => is_order_received_page()],
      'app/templates/user/my-account.php' => [fn() => is_account_page() && is_user_logged_in()],
    ]);

    foreach ($templateMap as $templateFile => $conditionals) {
      foreach ($conditionals as $conditionalFunction) {
        if (is_callable($conditionalFunction) && $conditionalFunction()) {
          $templatePath = $this->templateLoader->locateTemplate($templateFile);
          if ($templatePath) {
            include($templatePath);
            exit;
          }
        } elseif (is_string($conditionalFunction) && function_exists($conditionalFunction) && $conditionalFunction()) {
          $templatePath = $this->templateLoader->locateTemplate($templateFile);
          if ($templatePath) {
            include($templatePath);
            exit;
          }
        }
      }
    }
  }

  /**
   * Loads the custom 404 template from the plugin.
   * This respects the TemplateLoader's ability to check for theme overrides first.
   */
  public function override404Template($template)
  {
    $customTemplate = $this->templateLoader->locateTemplate('app/templates/404.php');

    if ($customTemplate) {
      return $customTemplate;
    }

    return $template;
  }
}
