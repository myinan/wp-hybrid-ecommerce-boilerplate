<?php

namespace App\Features\Checkout\AddressRules;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Handles custom address validation rules and locale settings for the Checkout.
 */
class AddressRulesService
{
  public function __construct()
  {
    // Hook into WooCommerce locale settings to modify field requirements
    add_filter('woocommerce_get_country_locale', [$this, 'customizeCountryLocale']);
  }

  /**
   * Customize address field requirements per country.
   * 
   * This affects both the frontend (if using WC fields) and the backend 
   * validation logic in WC_Checkout::validate_posted_data().
   *
   * @param array $locale The array of locale settings for all countries.
   * @return array Modified locale settings.
   */
  public function customizeCountryLocale(array $locale): array
  {
    // 1. Define Default Customizations (e.g. Turkey Postcode optional)
    $defaults = [
      'TR' => [
        'postcode' => [
          'required' => false,
          'hidden'   => false, // Can be set to true to hide field
        ]
      ]
    ];

    // 2. Allow client theme to override or add new country rules
    // Example usage in theme:
    // add_filter('ecommerce_core_address_locale_overrides', function($rules) {
    //     $rules['US']['state']['label'] = 'State / Province';
    //     return $rules;
    // });
    $overrides = apply_filters('ecommerce_core_address_locale_overrides', $defaults);

    // 3. Apply overrides to the main locale array
    foreach ($overrides as $countryCode => $fields) {
      if (!isset($locale[$countryCode])) {
        $locale[$countryCode] = [];
      }

      foreach ($fields as $fieldKey => $props) {
        // Ensure field exists in locale array before merging to prevent warnings
        if (!isset($locale[$countryCode][$fieldKey])) {
          $locale[$countryCode][$fieldKey] = [];
        }

        $locale[$countryCode][$fieldKey] = array_merge($locale[$countryCode][$fieldKey], $props);
      }
    }

    return $locale;
  }
}
