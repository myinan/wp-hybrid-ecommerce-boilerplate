<?php

namespace App\Features\Logistics\ShipmentTracking\Email;

use App\Features\Logistics\ShipmentTracking\Domain\ShipmentTrackingRepository;
use WC_Order;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Injects tracking information into the Customer Completed Order email.
 */
class ShipmentTrackingEmailService
{
  private ShipmentTrackingRepository $repository;

  public function __construct(ShipmentTrackingRepository $repository)
  {
    $this->repository = $repository;
    add_action('woocommerce_email_after_order_table', [$this, 'addTrackingInfoToEmail'], 10, 4);
  }

  public function addTrackingInfoToEmail($order, $sent_to_admin, $plain_text, $email): void
  {
    if ($sent_to_admin || $plain_text || $email->id !== 'customer_completed_order') {
      return;
    }

    // Allow disabling email injection
    if (!apply_filters('ecommerce_core_enable_shipment_email_injection', true, $order)) {
      return;
    }

    $trackingData = $this->repository->getTrackingData($order);

    if (empty($trackingData['trackingUrl'])) {
      return;
    }

    ob_start();
?>
    <div style="margin-top: 20px; margin-bottom: 20px; padding: 20px; background-color: #f7f7f7; border: 1px solid #e5e5e5; border-radius: 4px;">
      <h3 style="margin-top: 0; color: #333;">Kargo Takip Bilgileri</h3>
      <p style="margin-bottom: 10px;">Siparişiniz kargoya verilmiştir.</p>

      <table style="width: 100%; border-collapse: collapse;">
        <tr>
          <td style="padding: 5px 0;"><strong>Kargo Firması:</strong></td>
          <td style="padding: 5px 0;"><?php echo esc_html($trackingData['companyName']); ?></td>
        </tr>
        <tr>
          <td style="padding: 5px 0;"><strong>Takip Kodu:</strong></td>
          <td style="padding: 5px 0; font-family: monospace; font-size: 16px; font-weight: bold; letter-spacing: 1px;"><?php echo esc_html($trackingData['barcode']); ?></td>
        </tr>
      </table>

      <p style="margin-top: 15px; margin-bottom: 20px; font-size: 13px; color: #666;">
        Takip kodunuzu kopyalayıp aşağıdaki butona tıklayarak sorgulama ekranına gidebilirsiniz.
      </p>

      <a href="<?php echo esc_url($trackingData['trackingUrl']); ?>" target="_blank" style="display: inline-block; background-color: #333; color: #ffffff; text-decoration: none; padding: 12px 24px; border-radius: 4px; font-weight: bold; text-align: center;">
        Kargo Sorgulama Ekranına Git
      </a>
    </div>
<?php
    $html = ob_get_clean();

    // Allow filtering the final HTML output
    echo apply_filters('ecommerce_core_shipment_email_html', $html, $trackingData, $order);
  }
}
