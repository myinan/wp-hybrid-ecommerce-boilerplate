<?php

namespace App\Features\Order\StoreApiExtensions\Order;

use WC_Order;
use App\Shared\Lang\DataTranslator;
use App\Shared\Payment\PaymentGatewayManager;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Service responsible for extending top-level order data.
 * Handles injection of order numbers, dates, payment titles, and custom billing info.
 */
class OrderExtensionService
{
  private DataTranslator $dataTranslator;
  private PaymentGatewayManager $paymentManager;

  /**
   * Constructor.
   * 
   * @param DataTranslator $dataTranslator Service for handling translated options.
   * @param PaymentGatewayManager $paymentManager Service for managing payment gateways constants.
   */
  public function __construct(DataTranslator $dataTranslator, PaymentGatewayManager $paymentManager)
  {
    $this->dataTranslator = $dataTranslator;
    $this->paymentManager = $paymentManager;
  }

  /**
   * Enriches the response data with additional order-level information.
   *
   * @param array $data The current response data from the API.
   * @param WC_Order $order The WooCommerce order object.
   * @return array The modified response data.
   */
  public function extendOrderData(array $data, WC_Order $order): array
  {
    if (!isset($data['extensions'])) {
      $data['extensions'] = [];
    }

    // --- Prepare Payment Method Info ---
    $paymentMethodId = $order->get_payment_method();
    $paymentTitle = $order->get_payment_method_title();
    $instructions = '';
    $accountDetails = [];

    // Specific logic for BACS (Bank Transfer)
    // Use the constant from PaymentGatewayManager instead of magic string 'bacs'
    if ($paymentMethodId === $this->paymentManager::BACS) {
      // 1. Title: Try ACF Translation first
      $translatedTitle = $this->dataTranslator->getOption('bacs_title');
      if (!empty($translatedTitle)) {
        $paymentTitle = $translatedTitle;
      }

      // 2. Instructions: Try ACF Translation first
      $instructions = $this->dataTranslator->getOption('bacs_instructions');

      // 3. Fallback: If ACF translation is empty (e.g. default language), get from Gateway Settings
      if (empty($instructions)) {
        $gateways = WC()->payment_gateways()->payment_gateways();
        // Use constant for array key access as well
        if (isset($gateways[$this->paymentManager::BACS])) {
          $bacs = $gateways[$this->paymentManager::BACS];
          $instructions = $bacs->get_option('instructions');

          if (empty($translatedTitle)) {
            $paymentTitle = $bacs->get_title();
          }
        }
      }

      $accountDetails = get_option('woocommerce_bacs_accounts', []);
    }

    // 1. Inject Additional Order Info
    $data['extensions']['additional_order_info'] = [
      'order_number' => $order->get_order_number(),
      'date_created' => $order->get_date_created() ? $order->get_date_created()->format('c') : '',
      'customer_note' => $order->get_customer_note(),
      'payment_method_info' => [
        'method_id'       => $paymentMethodId,
        'title'           => $paymentTitle,
        'instructions'    => wpautop(wptexturize($instructions)),
        'account_details' => $accountDetails,
      ],
    ];

    // 2. Inject Additional Billing Info (TCKN/VKN)
    $data['extensions']['additional_billing_info'] = [
      'customer_type' => $order->get_meta('_billing_customer_type') ?: 'individual',
      'tckn'          => $order->get_meta('_billing_tckn') ?: '',
      'vkn'           => $order->get_meta('_billing_vkn') ?: '',
    ];

    // 3. Inject Legal Agreements Snapshot
    $data['extensions']['legal_agreements_snapshot'] = [
      'preliminary_html' => $order->get_meta('_static_preliminary_info_form_html'),
      'sales_html'       => $order->get_meta('_static_distance_sales_agreement_html'),
    ];

    // 4. Inject Delivery Estimation Snapshot (Permanent record from order meta)
    $data['extensions']['delivery_estimation'] = [
      'display_string' => $order->get_meta('_expected_delivery_display'),
      'min_date'       => $order->get_meta('_expected_delivery_min_date'),
      'max_date'       => $order->get_meta('_expected_delivery_max_date'),
      'min_days'       => (int) $order->get_meta('_expected_delivery_min_days'),
      'max_days'       => (int) $order->get_meta('_expected_delivery_max_days'),
    ];

    // Allow theme to inject entirely new objects into the extensions payload
    // e.g., $data['extensions']['gift_wrap_info'] = ...
    return apply_filters('ecommerce_core_store_api_order_extensions', $data, $order);
  }
}
