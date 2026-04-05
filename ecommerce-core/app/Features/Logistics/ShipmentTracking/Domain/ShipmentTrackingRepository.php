<?php

namespace App\Features\Logistics\ShipmentTracking\Domain;

use WC_Order;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Repository for managing Shipping Companies and Order Tracking data.
 */
class ShipmentTrackingRepository
{
  private const OPTION_KEY = 'shipping_companies'; // ACF Option Field Name
  private const ORDER_KEY_COMPANY = '_shipping_company_key';
  private const ORDER_KEY_BARCODE = '_tracking_barcode';

  /**
   * Retrieves the list of configured shipping companies.
   * Merges Global Settings (ACF) with any filtered additions.
   *
   * @return array [ ['company_name' => 'Yurtici', 'tracking_url_pattern' => '...'], ... ]
   */
  public function getCompanies(): array
  {
    $companies = [];

    if (function_exists('get_field')) {
      $acfCompanies = get_field(self::OPTION_KEY, 'option');
      if (is_array($acfCompanies)) {
        $companies = $acfCompanies;
      }
    }

    // Allow theme to inject companies programmatically (e.g. from an API integration)
    return apply_filters('ecommerce_core_shipping_companies_list', $companies);
  }

  /**
   * Saves tracking information to an order.
   */
  public function saveTrackingData(int $orderId, string $companyKey, string $barcode): void
  {
    $order = wc_get_order($orderId);
    if (!$order) return;

    $order->update_meta_data(self::ORDER_KEY_COMPANY, sanitize_text_field($companyKey));
    $order->update_meta_data(self::ORDER_KEY_BARCODE, sanitize_text_field($barcode));

    // Allow theme to perform extra actions (e.g. send SMS via 3rd party)
    do_action('ecommerce_core_saved_shipment_tracking', $order, $companyKey, $barcode);

    $order->save();
  }

  /**
   * Retrieves tracking information from an order.
   *
   * @param WC_Order $order
   * @return array{companyKey: string, barcode: string, companyName: string, trackingUrl: string}
   */
  public function getTrackingData(WC_Order $order): array
  {
    $companyKey = $order->get_meta(self::ORDER_KEY_COMPANY);
    $barcode = $order->get_meta(self::ORDER_KEY_BARCODE);

    $companyName = '';
    $trackingUrl = '';

    if ($companyKey && $barcode) {
      $companies = $this->getCompanies();
      foreach ($companies as $company) {
        // We use the company name as the key (sanitized) for simplicity in selection
        if (sanitize_title($company['company_name']) === $companyKey) {
          $companyName = $company['company_name'];
          // Use the static URL provided in settings
          $trackingUrl = $company['tracking_url_pattern'];
          break;
        }
      }

      // Dynamic URL Generation: If URL pattern contains placeholders like {barcode}
      // Note: Default implementation assumes simple static URL, but filtering allows dynamic replacement
      if (!empty($trackingUrl) && strpos($trackingUrl, '{barcode}') !== false) {
        $trackingUrl = str_replace('{barcode}', $barcode, $trackingUrl);
      }
    }

    $data = [
      'companyKey' => $companyKey,
      'barcode' => $barcode,
      'companyName' => $companyName,
      'trackingUrl' => $trackingUrl
    ];

    return apply_filters('ecommerce_core_shipment_tracking_data', $data, $order);
  }
}
