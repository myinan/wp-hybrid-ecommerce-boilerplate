<?php

namespace App\Shared\Payment;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Manages Payment Gateway constants and availability checks.
 * Central source of truth for Payment Gateway IDs across the theme.
 */
class PaymentGatewayManager
{
  // --- Core WooCommerce Gateways ---
  public const BACS = 'bacs';
  public const CHEQUE = 'cheque';
  public const COD = 'cod';
  public const PAYPAL = 'paypal';

  // --- Custom / Third Party Gateways ---
  public const IYZICO = 'iyzico_checkout_form';
  public const PAYTR = 'paytr_iframe';
  public const PLUXEE = 'pluxee_otp';

  /**
   * Checks if a specific gateway is enabled in WooCommerce settings.
   *
   * @param string $gatewayId
   * @return bool
   */
  public function isGatewayEnabled(string $gatewayId): bool
  {
    $isEnabled = false;

    if (class_exists('WooCommerce')) {
      $gateways = WC()->payment_gateways()->payment_gateways();
      if (isset($gateways[$gatewayId])) {
        $isEnabled = $gateways[$gatewayId]->enabled === 'yes';
      }
    }

    // Filter: Allow themes to programmatically override enabled status (e.g. logic based on user role)
    return apply_filters('ecommerce_core_gateway_is_enabled', $isEnabled, $gatewayId);
  }

  /**
   * Returns an array of all defined gateway IDs for frontend localization.
   *
   * @return array
   */
  public function getGatewayIds(): array
  {
    $ids = [
      'BACS' => self::BACS,
      'CHEQUE' => self::CHEQUE,
      'COD' => self::COD,
      'PAYPAL' => self::PAYPAL,
      'IYZICO' => self::IYZICO,
      'PAYTR' => self::PAYTR,
      'PLUXEE' => self::PLUXEE,
    ];

    // Filter: Allow themes to register custom payment gateways
    return apply_filters('ecommerce_core_payment_gateway_ids', $ids);
  }
}
