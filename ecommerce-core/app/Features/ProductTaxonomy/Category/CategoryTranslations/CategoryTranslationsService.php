<?php

namespace App\Features\ProductTaxonomy\Category\CategoryTranslations;

use App\Features\ProductTaxonomy\Category\CategoryTranslations\Admin\CategoryTranslationsAdminService;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Main service for the Category Translations feature.
 * Orchestrates the Admin UI for translating categories via ACF.
 * REST API logic has been consolidated into the centralized CategoryTreeController.
 */
class CategoryTranslationsService
{
  /**
   * Constructor.
   *
   * @param CategoryTranslationsAdminService $adminService The admin service for this feature.
   */
  public function __construct(CategoryTranslationsAdminService $adminService)
  {
    // The act of injecting the AdminService is enough to instantiate it
    // and trigger its own constructor, which registers the necessary ACF hooks.
  }
}
