<?php

namespace App\Features\Logistics\DeliveryEstimation\Admin;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Handles adding and saving custom transit time settings for WooCommerce shipping methods.
 */
class TransitTimeSettings
{
  public function __construct()
  {
    // Allow themes to define which shipping methods support transit time settings
    $supportedMethods = apply_filters('ecommerce_core_transit_time_shipping_methods', [
      'flat_rate',
      'free_shipping',
      'local_pickup'
    ]);

    foreach ($supportedMethods as $method) {
      add_filter("woocommerce_shipping_instance_form_fields_{$method}", [$this, 'addTransitFields']);
    }
  }

  /**
   * Appends business-day based transit fields to the shipping method instance settings.
   */
  public function addTransitFields(array $fields): array
  {
    $customFields = [
      'min_transit' => [
        'title'       => 'Min. Kargo Süresi (İş Günü)',
        'type'        => 'number',
        'placeholder' => 'Örn: 1',
        'description' => 'Paketin kargoya verildikten sonra ulaşması için gereken minimum iş günü.',
        'desc_tip'    => true,
        'custom_attributes' => ['min' => 0],
      ],
      'max_transit' => [
        'title'       => 'Max. Kargo Süresi (İş Günü)',
        'type'        => 'number',
        'placeholder' => 'Örn: 3',
        'description' => 'Paketin kargoya verildikten sonra ulaşması için gereken maksimum iş günü.',
        'desc_tip'    => true,
        'custom_attributes' => ['min' => 0],
      ]
    ];

    // Allow themes to modify or add extra fields to the shipping method settings
    $customFields = apply_filters('ecommerce_core_transit_time_settings_fields', $customFields);

    return array_merge($fields, $customFields);
  }
}
