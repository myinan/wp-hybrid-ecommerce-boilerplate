<?php

namespace App\Core\Setup;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Handles basic theme configurations like menus, image sizes, and editor support.
 */
class EnvironmentSetup
{
  /**
   * Retrieves the active header variant. Filterable by the client theme.
   * 
   * @return string The key of the active header variant.
   */
  public static function getActiveHeaderVariant(): string
  {
    return apply_filters('ecommerce_core_active_header_variant', 'default');
  }

  /**
   * Retrieves the active footer variant. Filterable by the client theme.
   * 
   * @return string The key of the active footer variant.
   */
  public static function getActiveFooterVariant(): string
  {
    return apply_filters('ecommerce_core_active_footer_variant', 'default');
  }

  public function __construct()
  {
    add_action('after_setup_theme', [$this, 'setupThemeSupport']);
    add_action('init', [$this, 'removeEditorSupport']);

    // --- Admin Login Branding ---
    add_action('login_enqueue_scripts', [$this, 'customizeLoginLogo']);
    add_filter('login_headerurl', [$this, 'customizeLoginLogoUrl']);
    add_filter('login_headertext', [$this, 'customizeLoginLogoTitle']);

    // --- Admin Context Favicon (Dashboard and Login only) ---
    // Frontend favicon is handled by HeadDataProvider.php
    add_action('admin_head', [$this, 'customizeAdminFavicon']);
    add_action('login_head', [$this, 'customizeAdminFavicon']);
  }

  public function setupThemeSupport(): void
  {
    // Allow the thin theme to add or remove menu locations
    $menus = apply_filters('ecommerce_core_nav_menus', [
      'primary_menu'          => 'Primary Menu',
      'quick_links_menu'      => 'Footer - Quick Links',
      'shop_links_menu'       => 'Footer - Shop Links',
      'legal_links_menu'      => 'Footer - Legal Links',
      'mobile_shopping_menu'  => 'Mobile - Shopping Section',
      'mobile_corporate_menu' => 'Mobile - Corporate Section',
      'mobile_legal_menu'     => 'Mobile - Legal Section',
      'top_bar_links_menu'    => 'Top Bar Links',
    ]);

    register_nav_menus($menus);

    add_theme_support('post-thumbnails');
    add_post_type_support('post', 'excerpt');
    add_post_type_support('post', 'page-attributes');

    $this->registerImageSizes();

    remove_theme_support('core-block-patterns');
  }

  /**
   * Defines and registers custom image sizes for the theme.
   */
  private function registerImageSizes(): void
  {
    // Allow themes to define their own image sizes via filter
    $imageSizes = apply_filters('ecommerce_core_image_sizes', [
      'thumbnail'    => ['width' => 600,  'height' => 0, 'crop' => 0],
      'medium'       => ['width' => 1000, 'height' => 0, 'crop' => 0],
      'large'        => ['width' => 1200, 'height' => 0, 'crop' => 0],
      'medium_large' => ['width' => 0,    'height' => 0, 'crop' => 0],
      'banner-large' => ['width' => 1920, 'height' => 0, 'crop' => false], // Custom size
    ]);

    // Apply standard WordPress sizes
    foreach (['thumbnail', 'medium', 'large', 'medium_large'] as $size) {
      if (isset($imageSizes[$size])) {
        update_option("{$size}_size_w", $imageSizes[$size]['width']);
        update_option("{$size}_size_h", $imageSizes[$size]['height']);
        if (isset($imageSizes[$size]['crop'])) {
          update_option("{$size}_crop", $imageSizes[$size]['crop']);
        }
      }
    }

    // Apply custom sizes
    if (isset($imageSizes['banner-large'])) {
      add_image_size(
        'banner-large',
        $imageSizes['banner-large']['width'],
        $imageSizes['banner-large']['height'],
        $imageSizes['banner-large']['crop']
      );
    }

    if (class_exists('WooCommerce')) {
      update_option('woocommerce_thumbnail_image_width', 600);
      update_option('woocommerce_single_image_width', 1000);
      update_option('woocommerce_gallery_thumbnail_image_width', 150);

      add_filter('woocommerce_get_image_size_thumbnail', function () {
        return ['width' => 600, 'height' => 0, 'crop' => 0];
      });

      add_filter('woocommerce_get_image_size_single', function () {
        return ['width' => 1000, 'height' => 0, 'crop' => 0];
      });

      add_filter('woocommerce_get_image_size_gallery_thumbnail', function () {
        return ['width' => 150, 'height' => 0, 'crop' => 0];
      });
    }
  }

  public function removeEditorSupport(): void
  {
    remove_post_type_support('post', 'editor');
  }

  /**
   * Injects custom CSS into the login page to replace the WordPress logo
   * with the theme header logo from General Settings.
   */
  public function customizeLoginLogo(): void
  {
    $logoUrl = get_field('theme_header_logo', 'option');

    if (!$logoUrl) {
      return;
    }

?>
    <style type="text/css">
      #login h1 a,
      .login h1 a {
        background-image: url(<?php echo esc_url($logoUrl); ?>);
        height: 80px;
        width: 100%;
        background-size: contain;
        background-repeat: no-repeat;
        padding-bottom: 20px;
      }
    </style>
<?php
  }

  /**
   * Changes the URL the login logo links to.
   */
  public function customizeLoginLogoUrl(): string
  {
    return home_url();
  }

  /**
   * Changes the hover text (title attribute) of the login logo.
   */
  public function customizeLoginLogoTitle(): string
  {
    return get_bloginfo('name');
  }

  /**
   * Outputs the favicon link tag specifically for the Admin Dashboard and Login page.
   */
  public function customizeAdminFavicon(): void
  {
    $iconUrl = get_field('theme_website_icon', 'option');

    if (!$iconUrl) {
      return;
    }

    echo '<link rel="shortcut icon" href="' . esc_url($iconUrl) . '" />';
  }
}
