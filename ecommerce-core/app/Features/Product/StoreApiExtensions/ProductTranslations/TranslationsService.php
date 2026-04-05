<?php

namespace App\Features\Product\StoreApiExtensions\ProductTranslations;

use App\Shared\Api\WCStoreApi\StoreApiRegistry;
use App\Features\Product\StoreApiExtensions\ProductTranslations\Admin\ProductTranslationsAdminService;
use App\Features\Product\StoreApiExtensions\ProductTranslations\Api\TranslationsStoreApiExtender;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Wires up the Product Translations feature.
 * This service's constructor registers the API extender. The AdminService is passed
 * simply to ensure it is instantiated by the DI container, which in turn
 * registers its hooks via its own constructor.
 */
class TranslationsService
{
  /**
   * Constructor.
   *
   * @param StoreApiRegistry $registry The central registry for Store API extenders.
   * @param TranslationsStoreApiExtender $apiExtender The specific API extender for this feature.
   * @param ProductTranslationsAdminService $adminService The admin service for this feature.
   */
  public function __construct(
    StoreApiRegistry $registry,
    TranslationsStoreApiExtender $apiExtender,
    ProductTranslationsAdminService $adminService
  ) {
    // The only explicit action needed here is registering the API extender.
    $registry->register('product_translations', $apiExtender);

    // The $adminService is injected but not directly used. Its presence in the
    // constructor ensures the DI container creates it, and its own constructor
    // handles adding the necessary WordPress hooks.
  }
}
