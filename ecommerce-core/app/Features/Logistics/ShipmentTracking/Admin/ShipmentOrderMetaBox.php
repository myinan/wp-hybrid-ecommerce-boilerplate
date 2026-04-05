<?php

namespace App\Features\Logistics\ShipmentTracking\Admin;

use App\Features\Logistics\ShipmentTracking\Domain\ShipmentTrackingRepository;
use WC_Order;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Adds a meta box to the Order Edit screen to manage shipment tracking info.
 */
class ShipmentOrderMetaBox
{
  private ShipmentTrackingRepository $repository;

  public function __construct(ShipmentTrackingRepository $repository)
  {
    $this->repository = $repository;
    add_action('add_meta_boxes', [$this, 'addMetaBox']);
    add_action('save_post', [$this, 'saveLegacyOrderMeta']);
    add_action('woocommerce_process_shop_order_meta', [$this, 'saveLegacyOrderMeta']);
    add_action('admin_enqueue_scripts', [$this, 'enqueueAssets']);
  }

  public function enqueueAssets($hook): void
  {
    $screen = get_current_screen();
    if (!$screen) return;

    if ($screen->id === 'shop_order' || $screen->id === 'woocommerce_page_wc-orders') {
      $pluginUri = ECOMMERCE_CORE_URL;
      wp_enqueue_script(
        'shipment-guard',
        $pluginUri . 'app/Features/Logistics/ShipmentTracking/Admin/assets/js/shipmentGuard.js',
        ['jquery'],
        '1.0.0',
        true
      );
    }
  }

  public function addMetaBox(): void
  {
    // Allow theme to disable this metabox completely
    if (!apply_filters('ecommerce_core_enable_shipment_metabox', true)) {
      return;
    }

    $screens = ['shop_order', 'woocommerce_page_wc-orders'];

    foreach ($screens as $screen) {
      add_meta_box(
        'shipment_tracking',
        'Kargo Takip Bilgileri',
        [$this, 'renderMetaBox'],
        $screen,
        'side',
        'default'
      );
    }
  }

  public function renderMetaBox($post_or_order_object): void
  {
    $order = ($post_or_order_object instanceof WC_Order) ? $post_or_order_object : wc_get_order($post_or_order_object->ID);
    if (!$order) return;

    $trackingData = $this->repository->getTrackingData($order);
    $companies = $this->repository->getCompanies();

    wp_nonce_field('save_shipment_tracking_data', 'shipment_tracking_nonce');
?>
    <div class="shipment-tracking-fields">
      <p class="form-field form-field-wide">
        <label for="shipping_company_select">Kargo Firması:</label>
        <select name="shipping_company_select" id="shipping_company_select" style="width:100%;">
          <option value="">Seçiniz...</option>
          <?php foreach ($companies as $company) :
            $key = sanitize_title($company['company_name']);
          ?>
            <option value="<?php echo esc_attr($key); ?>" <?php selected($trackingData['companyKey'], $key); ?>>
              <?php echo esc_html($company['company_name']); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </p>

      <p class="form-field form-field-wide">
        <label for="tracking_barcode_input">Takip Kodu / Barkod:</label>
        <input type="text" name="tracking_barcode_input" id="tracking_barcode_input" value="<?php echo esc_attr($trackingData['barcode']); ?>" style="width:100%;" />
      </p>

      <?php if ($trackingData['trackingUrl']) : ?>
        <p style="margin-top: 10px; font-size: 12px; color: #666;">
          <strong>Müşteri Linki:</strong> <a href="<?php echo esc_url($trackingData['trackingUrl']); ?>" target="_blank"><?php echo esc_html($trackingData['companyName']); ?> Sorgulama Ekranı</a>
        </p>
      <?php endif; ?>

      <?php do_action('ecommerce_core_after_shipment_metabox_fields', $order, $trackingData); ?>
    </div>
<?php
  }

  public function saveLegacyOrderMeta($post_id): void
  {
    if (!isset($_POST['shipment_tracking_nonce'])) return;
    if (!wp_verify_nonce($_POST['shipment_tracking_nonce'], 'save_shipment_tracking_data')) return;

    $orderId = $post_id;

    if (!current_user_can('edit_shop_order', $orderId)) return;

    $company = isset($_POST['shipping_company_select']) ? sanitize_text_field($_POST['shipping_company_select']) : '';
    $barcode = isset($_POST['tracking_barcode_input']) ? sanitize_text_field($_POST['tracking_barcode_input']) : '';

    $this->repository->saveTrackingData($orderId, $company, $barcode);
  }
}
