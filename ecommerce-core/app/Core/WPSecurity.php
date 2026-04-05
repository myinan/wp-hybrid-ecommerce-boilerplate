<?php

namespace App\Core;

/**
 * WordPress Security Hardening Service
 */

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

class WPSecurity
{
  public function __construct()
  {
    $this->initializeHooks();
  }

  private function initializeHooks(): void
  {
    // 1. General Hardening
    if (apply_filters('ecommerce_core_disable_xmlrpc', true)) {
      add_filter('xmlrpc_enabled', '__return_false');
    }

    add_action('init', [$this, 'removeWpVersionNumber']);
    add_action('init', [$this, 'removeHeadLinks']);
    add_action('send_headers', [$this, 'sendSecurityHeaders']);

    // 2. Anti-Enumeration
    add_action('template_redirect', [$this, 'disableAuthorArchives']);
    add_filter('rest_endpoints', [$this, 'disableUserEndpoints']);

    // 3. Disable Comments
    if (apply_filters('ecommerce_core_disable_comments', true)) {
      add_action('init', [$this, 'disableComments']);
    }
  }

  public function sendSecurityHeaders(): void
  {
    if (!headers_sent()) {
      // Allow themes to modify or add security headers
      $headers = apply_filters('ecommerce_core_security_headers', [
        'X-Frame-Options' => 'SAMEORIGIN',
        'X-Content-Type-Options' => 'nosniff',
        'Referrer-Policy' => 'strict-origin-when-cross-origin',
        'X-XSS-Protection' => '1; mode=block'
      ]);

      foreach ($headers as $key => $value) {
        header("$key: $value");
      }
    }
  }

  public function disableAuthorArchives(): void
  {
    if (is_admin()) return;

    if (is_author() || isset($_GET['author'])) {
      wp_safe_redirect(home_url(), 301);
      exit;
    }
  }

  public function disableUserEndpoints(array $endpoints): array
  {
    if (current_user_can('edit_posts')) {
      return $endpoints;
    }

    // Allow themes to whitelist specific endpoints if needed
    if (apply_filters('ecommerce_core_disable_users_endpoint', true)) {
      if (isset($endpoints['/wp/v2/users'])) {
        unset($endpoints['/wp/v2/users']);
      }
    }

    return $endpoints;
  }

  public function removeWpVersionNumber(): void
  {
    remove_action('wp_head', 'wp_generator');
    add_filter('the_generator', '__return_false');
  }

  public function removeHeadLinks(): void
  {
    remove_action('wp_head', 'wlwmanifest_link');
    remove_action('wp_head', 'rsd_link');
    remove_action('wp_head', 'wp_shortlink_wp_head', 10);
    remove_action('wp_head', 'rest_output_link_wp_head', 10);
  }

  public function disableComments(): void
  {
    $post_types = apply_filters('ecommerce_core_disable_comments_post_types', ['post', 'product']);

    foreach ($post_types as $post_type) {
      if (post_type_exists($post_type)) {
        remove_post_type_support($post_type, 'comments');
        remove_post_type_support($post_type, 'trackbacks');
      }
    }

    add_filter('comments_open', '__return_false', 20, 2);
    add_filter('pings_open', '__return_false', 20, 2);
    add_filter('comments_array', '__return_empty_array', 10, 2);

    add_action('admin_menu', function () {
      remove_menu_page('edit-comments.php');
      remove_submenu_page('edit.php?post_type=product', 'product-reviews');
    }, 999);

    add_action('wp_before_admin_bar_render', function () {
      global $wp_admin_bar;
      $wp_admin_bar->remove_menu('comments');
    });

    // Disable REST API Comment endpoints
    add_filter('rest_endpoints', function ($endpoints) {
      if (current_user_can('edit_posts')) return $endpoints;

      $routes_to_disable = [
        '/wp/v2/comments',
        '/wp/v2/comments/(?P<id>[\d]+)',
        '/wc/v3/products/reviews',
        '/wc/v3/products/reviews/(?P<id>[\d]+)',
      ];

      foreach ($routes_to_disable as $route) {
        if (isset($endpoints[$route])) {
          unset($endpoints[$route]);
        }
      }
      return $endpoints;
    });
  }
}
