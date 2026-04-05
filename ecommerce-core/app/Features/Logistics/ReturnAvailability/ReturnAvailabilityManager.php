<?php

namespace App\Features\Logistics\ReturnAvailability;

use App\Features\Logistics\ReturnAvailability\Api\ReturnAvailabilityStoreApiExtender;
use App\Shared\Api\WCStoreApi\StoreApiRegistry;

if (!defined('ABSPATH')) {
  exit;
}

/**
 * Orchestrator for the Return Availability feature.
 * Connects the logic, API extensions, and admin settings.
 */
class ReturnAvailabilityManager
{
  public function __construct(
    StoreApiRegistry $registry,
    ReturnAvailabilityStoreApiExtender $extender
  ) {
    // Register the extender to inject calculation data into Store API responses
    $registry->register('return_availability', $extender);

    // Register ACF fields for products and categories
    add_action('acf/init', [$this, 'registerAcfFields']);
  }

  public function registerAcfFields(): void
  {
    if (!function_exists('acf_add_local_field_group')) {
      return;
    }

    // Common Choices
    $choices = [
      'default' => 'Varsayılan (Global Ayarı Kullan)',
      'yes'     => 'Evet (İade Edilebilir)',
      'no'      => 'Hayır (İade Edilemez)',
    ];

    // 1. Category-Level Fields
    acf_add_local_field_group([
      'key' => 'group_category_return_availability',
      'title' => 'Kategori İade Ayarları',
      'fields' => [
        [
          'key' => 'field_cat_return_available',
          'label' => 'İade Kabul Ediliyor mu?',
          'name' => 'cat_return_available',
          'type' => 'select',
          'choices' => $choices,
          'default_value' => 'default',
          'ui' => 1,
        ],
        [
          'key' => 'field_cat_return_days',
          'label' => 'İade Süresi (Gün)',
          'name' => 'cat_return_days',
          'type' => 'number',
          'instructions' => 'Varsayılan süreyi ezmek için doldurun.',
          'conditional_logic' => [[['field' => 'field_cat_return_available', 'operator' => '==', 'value' => 'yes']]],
        ],
      ],
      'location' => [[['param' => 'taxonomy', 'operator' => '==', 'value' => 'product_cat']]],
    ]);

    // 2. Product-Level Fields (Overrides)
    acf_add_local_field_group([
      'key' => 'group_product_return_availability',
      'title' => 'İade Koşulları',
      'fields' => [
        [
          'key' => 'field_prod_return_available',
          'label' => 'İade Kabul Ediliyor mu?',
          'name' => 'prod_return_available',
          'type' => 'select',
          'choices' => $choices,
          'default_value' => 'default',
          'ui' => 1,
        ],
        [
          'key' => 'field_prod_return_days',
          'label' => 'İade Süresi (Gün)',
          'name' => 'prod_return_days',
          'type' => 'number',
          'instructions' => 'Varsayılan süreyi ezmek için doldurun.',
          'conditional_logic' => [[['field' => 'field_prod_return_available', 'operator' => '==', 'value' => 'yes']]],
        ],
      ],
      'location' => [[['param' => 'post_type', 'operator' => '==', 'value' => 'product']]],
      'position' => 'side',
    ]);
  }
}
