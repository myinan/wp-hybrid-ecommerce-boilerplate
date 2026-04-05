<?php

namespace App\Features\Logistics\DeliveryEstimation;

use App\Features\Logistics\DeliveryEstimation\Admin\TransitTimeSettings;
use App\Features\Logistics\DeliveryEstimation\Api\EstimationStoreApiExtender;
use App\Shared\Api\WCStoreApi\StoreApiRegistry;

if (!defined('ABSPATH')) {
  exit;
}

class DeliveryEstimationManager
{
  private TransitTimeSettings $transitTimeSettings;

  public function __construct(
    TransitTimeSettings $transitTimeSettings,
    StoreApiRegistry $registry,
    EstimationStoreApiExtender $extender
  ) {
    $this->transitTimeSettings = $transitTimeSettings;
    $registry->register('delivery_estimation', $extender);

    add_action('acf/init', [$this, 'registerAcfFields']);
  }

  public function registerAcfFields(): void
  {
    if (!function_exists('acf_add_local_field_group')) {
      return;
    }

    // 1. Category-Level Fields
    $categoryFields = [
      [
        'key' => 'field_cat_min_processing',
        'label' => 'Min. Hazırlık Süresi (İş Günü)',
        'name' => 'cat_min_processing',
        'type' => 'number',
        'instructions' => 'Bu kategorideki ürünler için varsayılan hazırlık süresi.',
        'wrapper' => ['width' => '50'],
      ],
      [
        'key' => 'field_cat_max_processing',
        'label' => 'Max. Hazırlık Süresi (İş Günü)',
        'name' => 'cat_max_processing',
        'type' => 'number',
        'wrapper' => ['width' => '50'],
      ],
    ];
    $categoryFields = apply_filters('ecommerce_core_delivery_estimation_category_acf_fields', $categoryFields);

    acf_add_local_field_group([
      'key' => 'group_category_delivery_time',
      'title' => 'Kategori Hazırlık Süresi',
      'fields' => $categoryFields,
      'location' => [[['param' => 'taxonomy', 'operator' => '==', 'value' => 'product_cat']]],
    ]);

    // 2. Product-Level Fields (Overrides)
    $productFields = [
      [
        'key' => 'field_prod_min_processing',
        'label' => 'Ürüne Özel Min. Hazırlık Süresi (İş Günü)',
        'name' => 'prod_min_processing',
        'type' => 'number',
        'instructions' => 'Kategori değerini ezmek için doldurun.',
        'wrapper' => ['width' => '50'],
      ],
      [
        'key' => 'field_prod_max_processing',
        'label' => 'Ürüne Özel Max. Hazırlık Süresi (İş Günü)',
        'name' => 'prod_max_processing',
        'type' => 'number',
        'wrapper' => ['width' => '50'],
      ],
    ];
    $productFields = apply_filters('ecommerce_core_delivery_estimation_product_acf_fields', $productFields);

    acf_add_local_field_group([
      'key' => 'group_product_delivery_time',
      'title' => 'Ürün Hazırlık Süresi Ayarları',
      'fields' => $productFields,
      'location' => [[['param' => 'post_type', 'operator' => '==', 'value' => 'product']]],
      'position' => 'side',
    ]);
  }
}
