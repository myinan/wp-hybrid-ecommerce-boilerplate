<?php

namespace App\Features\Logistics\DeliveryEstimation\Admin;

use WC_Order;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Handles displaying the persisted delivery estimation data in the WooCommerce Order Admin interface.
 */
class EstimationOrderDisplay
{
  /**
   * Constructor.
   * Hooks into the meta box registration for orders.
   */
  public function __construct()
  {
    add_action('add_meta_boxes', [$this, 'addDeliveryMetaBox']);
  }

  /**
   * Registers the delivery estimation meta box for both legacy and HPOS screens.
   */
  public function addDeliveryMetaBox(): void
  {
    $screens = ['shop_order', 'woocommerce_page_wc-orders'];

    foreach ($screens as $screen) {
      add_meta_box(
        'order_delivery_estimation',
        'Teslimat Tahmini',
        [$this, 'renderMetaBoxContent'],
        $screen,
        'side',
        'default'
      );
    }
  }

  /**
   * Renders the content of the delivery estimation meta box.
   *
   * @param \WP_Post|WC_Order $postOrOrder The post object or order object depending on the screen.
   */
  public function renderMetaBoxContent($postOrOrder): void
  {
    // Resolve the order object regardless of the admin screen type
    $order = ($postOrOrder instanceof WC_Order) ? $postOrOrder : wc_get_order($postOrOrder->ID);

    if (!$order) {
      return;
    }

    if (!apply_filters('ecommerce_core_render_delivery_estimation_meta_box', true, $order)) {
      return;
    }

    // Retrieve the persisted meta data
    $displayString = $order->get_meta('_expected_delivery_display');
    $minDate = $order->get_meta('_expected_delivery_min_date');
    $maxDate = $order->get_meta('_expected_delivery_max_date');
    $minDays = $order->get_meta('_expected_delivery_min_days');
    $maxDays = $order->get_meta('_expected_delivery_max_days');

    if (empty($displayString)) {
      echo '<p>Bu sipariş için teslimat tahmini bulunamadı.</p>';
      return;
    }

?>
    <div class="delivery-estimation-admin-box">
      <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 15px; padding: 10px; background: #f0f0f1; border-radius: 4px;">
        <span class="dashicons dashicons-truck" style="color: #2271b1; font-size: 30px; width: 30px; height: 30px;"></span>
        <div>
          <strong style="display: block; font-size: 14px;"><?php echo esc_html($displayString); ?></strong>
          <span style="font-size: 12px; color: #646970;">Tahmini Teslimat Aralığı</span>
        </div>
      </div>

      <table class="widefat fixed striped" style="border: none; box-shadow: none;">
        <tbody>
          <tr>
            <td><strong>Min. Tarih:</strong></td>
            <td><?php echo esc_html($minDate); ?></td>
          </tr>
          <tr>
            <td><strong>Max. Tarih:</strong></td>
            <td><?php echo esc_html($maxDate); ?></td>
          </tr>
          <tr>
            <td><strong>Min. İş Günü:</strong></td>
            <td><?php echo esc_html($minDays); ?> Gün</td>
          </tr>
          <tr>
            <td><strong>Max. İş Günü:</strong></td>
            <td><?php echo esc_html($maxDays); ?> Gün</td>
          </tr>
        </tbody>
      </table>

      <p style="margin-top: 15px; font-size: 11px; color: #646970; font-style: italic;">
        * Bu veriler sipariş oluşturulduğu andaki hazırlık ve kargo sürelerine göre hesaplanmıştır.
      </p>

      <?php do_action('ecommerce_core_after_delivery_estimation_meta_box', $order); ?>
    </div>
<?php
  }
}
