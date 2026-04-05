<?php

namespace App\Features\ProductTaxonomy\Tag\TagTranslations;

use App\Features\ProductTaxonomy\Tag\TagTranslations\Admin\TagTranslationsAdminService;
use App\Features\ProductTaxonomy\Tag\TagTranslations\Api\TagWPApiService;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Main service for the Tag Translations feature.
 * This service is instantiated by the DI container to ensure its dependent services
 * (Admin and API) are also instantiated, registering their hooks.
 */
class TagTranslationsService
{
  /**
   * Constructor.
   *
   * @param TagTranslationsAdminService $adminService The admin service for this feature.
   * @param TagWPApiService $apiService The WP REST API service for this feature.
   */
  public function __construct(
    TagTranslationsAdminService $adminService,
    TagWPApiService $apiService
  ) {
    // The constructor is intentionally left empty. Instantiating this service
    // via the DI container is sufficient to trigger the constructors of its
    // dependencies, which in turn register all necessary hooks.
  }
}
