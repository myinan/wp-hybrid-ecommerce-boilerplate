<?php

namespace App\Core;

use App\Shared\Payment\PaymentGatewayManager;
use App\Shared\Logger\LoggerInterface;

/**
 * WordPress & WooCommerce Business Restrictions Service
 *
 * This service handles specific business logic restrictions and modifications
 * to the default WordPress/WooCommerce functionality.
 */

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

class WPRestrictions
{
  private PaymentGatewayManager $paymentManager;
  private LoggerInterface $logger;

  /**
   * Public constructor. Registers all hooks upon instantiation.
   * 
   * @param PaymentGatewayManager $paymentManager
   * @param LoggerInterface $logger
   */
  public function __construct(PaymentGatewayManager $paymentManager, LoggerInterface $logger)
  {
    $this->paymentManager = $paymentManager;
    $this->logger = $logger;
    $this->initializeHooks();
  }

  /**
   * Initialize all hooks for this class.
   */
  private function initializeHooks(): void
  {
    // --- Admin Interface Restrictions ---
    if (is_admin()) {
      // Restriction 1: Prevent "Add new" for custom attributes in admin.
      add_action('woocommerce_product_options_attributes', [$this, 'renderGlobalAttributesNotice']);
      add_action('admin_head', [$this, 'hideCustomAttributeButtonCss']);

      // Restriction 2: Add a warning for "Any" attributes on variable products.
      add_action('woocommerce_variable_product_before_variations', [$this, 'displayConcreteVariationWarning']);
    }

    // --- Plugin Safety ---
    // Restriction 3: Prevent essential plugins from being deactivated accidentally.
    add_filter('plugin_action_links', [$this, 'preventEssentialPluginDeactivation'], 10, 2);
    add_filter('network_admin_plugin_action_links', [$this, 'preventEssentialPluginDeactivation'], 10, 2);

    // --- Payment Gateway Restrictions ---
    // Restriction 4: Disable Offline Payment Gateways to enforce digital-only flows if needed.
    if (class_exists('WooCommerce')) {
      add_filter('woocommerce_payment_gateways', [$this, 'disableOfflineGateways']);
      add_filter('woocommerce_available_payment_gateways', [$this, 'filterAvailableGateways']);

      if (is_admin()) {
        add_action('woocommerce_settings_tabs_checkout', [$this, 'renderOfflineGatewaysNotice']);
      }
    }

    // --- 3RD PARTY PLUGIN RESTRICTIONS ---
    // Disable "Facebook for WooCommerce" Frontend Pixel Injection if the filter allows (default: true)
    if (apply_filters('ecommerce_core_disable_fb_pixel', true)) {
      add_filter('facebook_for_woocommerce_integration_pixel_enabled', '__return_false');
      add_filter('woocommerce_facebook_pixel_enabled', '__return_false'); // Legacy hook
      add_filter('woocommerce_facebook_cart_tracking_enabled', '__return_false');
      add_filter('woocommerce_facebook_checkout_tracking_enabled', '__return_false');
    }
  }

  /**
   * Removes specific offline gateway classes from the registered gateways list.
   * This prevents them from loading entirely.
   *
   * @param array $gateways List of registered gateway classes.
   * @return array Filtered list.
   */
  public function disableOfflineGateways(array $gateways): array
  {
    // Filterable list of gateway class names to block
    $blocked = apply_filters('ecommerce_core_blocked_gateway_classes', [
      'WC_Gateway_Cheque', // Corresponds to PaymentGatewayManager::CHEQUE
      'WC_Gateway_COD',    // Corresponds to PaymentGatewayManager::COD
    ]);

    return array_filter($gateways, function ($gateway) use ($blocked) {
      return !in_array($gateway, $blocked, true);
    });
  }

  /**
   * Unsets specific gateways from the available gateways list on the frontend/checkout.
   * This is a secondary check to ensure they don't appear in the checkout UI.
   *
   * @param array $gateways Associative array of available gateways.
   * @return array Filtered gateways.
   */
  public function filterAvailableGateways(array $gateways): array
  {
    // Filterable list of gateway IDs to block
    $blockedIds = apply_filters('ecommerce_core_blocked_gateway_ids', [
      $this->paymentManager::COD,
      $this->paymentManager::CHEQUE
    ]);

    foreach ($blockedIds as $id) {
      if (isset($gateways[$id])) {
        unset($gateways[$id]);
      }
    }
    return $gateways;
  }

  /**
   * Displays a warning in the WooCommerce Checkout Settings tab if offline gateways
   * are programmatically disabled by this theme.
   */
  public function renderOfflineGatewaysNotice(): void
  {
    $disabled = true;
    $gateways = WC()->payment_gateways()->payment_gateways();

    // Re-fetch the blocked IDs to check current status
    $blockedIds = apply_filters('ecommerce_core_blocked_gateway_ids', [
      $this->paymentManager::COD,
      $this->paymentManager::CHEQUE
    ]);

    foreach ($gateways as $gateway) {
      if (in_array($gateway->id, $blockedIds, true)) {
        $disabled = false;
        break;
      }
    }

    if ($disabled) {
      echo '
            <div class="notice notice-warning">
                <p><strong>Çevrimdışı ödeme yöntemleri devre dışı:</strong> Kapıda Ödeme ve Çek yöntemleri eklenti düzeyinde kaldırılmıştır.</p>
            </div>
        ';
    }
  }

  /**
   * Displays a warning message on the product edit screen, advising against "Any" attribute options.
   * This is hooked into 'woocommerce_variable_product_before_variations'.
   */
  public function displayConcreteVariationWarning(): void
  {
?>
    <div class="notice notice-info inline" style="margin: 5px 0 15px;">
      <p><strong>Önemli Uyarı:</strong> Lütfen özellikler için 'Herhangi bir...' seçeneğini kullanmaktan kaçının. Bunun yerine, olası her özellik seçeneği için ayrı bir varyasyon oluşturun. Bu, ürünün ön yüzde doğru görüntülenmesi ve stok takibi için gereklidir.</p>
    </div>
    <?php
  }

  /**
   * Prevents essential plugins (ACF, WooCommerce) from being deactivated.
   *
   * @param array  $actions     An array of plugin action links.
   * @param string $plugin_file Path to the plugin file relative to the plugins directory.
   * @return array The modified array of plugin action links.
   */
  public function preventEssentialPluginDeactivation(array $actions, string $plugin_file): array
  {
    // Filterable list of protected plugins
    $protected_plugins = apply_filters('ecommerce_core_protected_plugins', [
      'advanced-custom-fields/acf.php',
      'advanced-custom-fields-pro/acf.php',
      'woocommerce/woocommerce.php',
      'ecommerce-core/ecommerce-core.php' // Self-protection
    ]);

    // Check if the current plugin is one of the protected plugins
    if (in_array($plugin_file, $protected_plugins)) {
      // If the 'deactivate' link exists, remove it
      if (isset($actions['deactivate'])) {
        unset($actions['deactivate']);
      }
    }

    return $actions;
  }

  /**
   * Displays a notice on the product attributes tab to guide users to use Global Attributes.
   */
  public function renderGlobalAttributesNotice(): void
  {
    if (!class_exists('WooCommerce')) {
      return;
    }

    $screen = get_current_screen();
    if ($screen && $screen->id === 'product') {
    ?>
      <div class="notice notice-info inline" style="margin: 5px 0 15px;">
        <p><strong>Not:</strong> Lütfen sadece önceden tanımlanmış "global" özellikleri kullanın. Yeni bir özellik eklemek için
          <a href="<?php echo esc_url(admin_url('edit.php?post_type=product&page=product_attributes')); ?>" target="_blank">Ürün Özellikleri</a>
          sayfasını kullanın.
        </p>
      </div>
<?php
    }
  }

  /**
   * Hides the "Add new" button for custom attributes using inline CSS.
   * This forces the user to select from existing global attributes.
   */
  public function hideCustomAttributeButtonCss(): void
  {
    if (!class_exists('WooCommerce')) {
      return;
    }

    $screen = get_current_screen();
    if ($screen && $screen->id === 'product') {
      echo '<style>
              #product_attributes .toolbar-top .add_custom_attribute {
                display: none !important;
              }
            </style>';
    }
  }
}
