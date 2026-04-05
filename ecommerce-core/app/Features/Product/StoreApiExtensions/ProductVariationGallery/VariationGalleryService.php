<?php

namespace App\Features\Product\StoreApiExtensions\ProductVariationGallery;

use App\Features\Product\StoreApiExtensions\ProductVariationGallery\Admin\VariationGalleryAdminService;
use App\Features\Product\StoreApiExtensions\ProductVariationGallery\Api\VariationGalleryStoreApiExtender;
use App\Shared\Api\WCStoreApi\StoreApiRegistry;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Wires up the Variation Gallery feature by registering its API extender and admin hooks.
 */
class VariationGalleryService
{
  public function __construct(
    StoreApiRegistry $registry,
    VariationGalleryStoreApiExtender $apiExtender,
    VariationGalleryAdminService $adminService
  ) {
    // Register the API extender
    $registry->register('variation_gallery', $apiExtender);

    // Register all admin-side hooks
    if (is_admin()) {
      add_action('admin_enqueue_scripts', [$adminService, 'enqueueAdminAssets']);
      add_action('woocommerce_variation_options', [$adminService, 'loadVariationGalleryField'], 10, 3);
      add_action('woocommerce_save_product_variation', [$adminService, 'saveVariationGalleryData'], 10, 2);
      add_action('wp_ajax_get_variation_gallery', [$adminService, 'getVariationGalleryHtml']);
    }
  }
}
