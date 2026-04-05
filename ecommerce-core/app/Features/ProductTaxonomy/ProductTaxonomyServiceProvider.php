<?php

namespace App\Features\ProductTaxonomy;

use App\Core\DI\DIContainer;

// --- Category Tree Domain & API ---
use App\Features\ProductTaxonomy\Category\Domain\CategoryTreeService;
use App\Features\ProductTaxonomy\Category\Api\Controllers\CategoryTreeController;
use App\Features\ProductTaxonomy\Category\Api\CategoryApiRegistrar;

// --- Attribute Types ---
use App\Features\ProductTaxonomy\Attribute\AttributeTypes\Admin\AttributeTypesAdminService;
use App\Features\ProductTaxonomy\Attribute\AttributeTypes\Model\AttributeTypesModel;
use App\Features\ProductTaxonomy\Attribute\AttributeTypes\AttributeTypesService;

// --- Attribute Translations ---
use App\Features\ProductTaxonomy\Attribute\AttributeTranslations\Admin\AttributeTranslationsAdminService;
use App\Features\ProductTaxonomy\Attribute\AttributeTranslations\Model\AttributeTranslationsModel;
use App\Features\ProductTaxonomy\Attribute\AttributeTranslations\AttributeTranslationsService;

// --- Attribute API ---
use App\Features\ProductTaxonomy\Attribute\Api\Controllers\AttributeController;
use App\Features\ProductTaxonomy\Attribute\Api\AttributeApiRegistrar;

// --- Category Translations ---
use App\Features\ProductTaxonomy\Category\CategoryTranslations\Admin\CategoryTranslationsAdminService;
use App\Features\ProductTaxonomy\Category\CategoryTranslations\Model\CategoryTranslationModel;
use App\Features\ProductTaxonomy\Category\CategoryTranslations\CategoryTranslationsService;

// --- Category UI Extensions ---
use App\Features\ProductTaxonomy\Category\CategoryGallery\CategoryGalleryService;
use App\Features\ProductTaxonomy\Category\CategoryOffcanvasImage\CategoryOffcanvasImageService;

// --- Tag Translations ---
use App\Features\ProductTaxonomy\Tag\TagTranslations\Admin\TagTranslationsAdminService;
use App\Features\ProductTaxonomy\Tag\TagTranslations\Api\TagWPApiService;
use App\Features\ProductTaxonomy\Tag\TagTranslations\Model\TagTranslationModel;
use App\Features\ProductTaxonomy\Tag\TagTranslations\TagTranslationsService;

/**
 * Registers all services related to the Product Taxonomy features (Attributes, Categories, Tags).
 */
class ProductTaxonomyServiceProvider
{
  public function register(DIContainer $container): void
  {
    // Do not register any taxonomy-related services if WooCommerce is not active.
    if (!class_exists('WooCommerce')) {
      return;
    }

    // =========================================================================
    // FEATURE: UNIFIED CATEGORY TREE (Domain & API)
    // =========================================================================

    // 1. The Domain Service: The SSOT for building and caching the hierarchy.
    $container->register('category_tree_service', function ($c) {
      return new CategoryTreeService(
        $c->get('data_translator'),
        $c->get('language_manager'),
        $c->get('theme_cache')
      );
    });

    // 2. The API Controller: Thin REST wrapper around the domain service.
    $container->register('category_tree_controller', function ($c) {
      return new CategoryTreeController(
        $c->get('api_response_builder'),
        $c->get('category_tree_service')
      );
    });

    // 3. The API Registrar: Handles route registration.
    $container->register('category_api_registrar', function ($c) {
      return new CategoryApiRegistrar(
        $c->get('category_tree_controller')
      );
    });

    // =========================================================================
    // FEATURE: CATEGORY EXTENSIONS (ADMIN & MODELS)
    // =========================================================================

    // Category Translations
    $container->register('category_translation_model', fn($c) => new CategoryTranslationModel($c->get('language_manager')));
    $container->register('category_translations_admin_service', fn($c) => new CategoryTranslationsAdminService($c->get('language_manager')));
    $container->register('category_translations_service', fn($c) => new CategoryTranslationsService($c->get('category_translations_admin_service')));

    // Category Gallery (Showcase)
    $container->register('category_gallery_service', fn($c) => new CategoryGalleryService());

    // Category Offcanvas Image (Mobile Menu)
    $container->register('category_offcanvas_image_service', fn($c) => new CategoryOffcanvasImageService());

    // =========================================================================
    // FEATURE: ATTRIBUTES
    // =========================================================================

    // 1. Attribute Types (Color Swatch, Image, Text Buttons)
    $container->register('attribute_types_model', fn($c) => new AttributeTypesModel());
    $container->register('attribute_types_admin_service', fn($c) => new AttributeTypesAdminService($c->get('attribute_types_model')));
    $container->register('attribute_types_service', fn($c) => new AttributeTypesService($c->get('attribute_types_model'), $c->get('attribute_types_admin_service')));

    // 2. Attribute Name & Term Translations
    $container->register('attribute_translations_model', fn($c) => new AttributeTranslationsModel($c->get('language_manager')));
    $container->register('attribute_translations_admin_service', fn($c) => new AttributeTranslationsAdminService($c->get('attribute_translations_model')));
    $container->register('attribute_translations_service', fn($c) => new AttributeTranslationsService($c->get('attribute_translations_model'), $c->get('attribute_translations_admin_service')));

    // 3. Attribute REST API
    $container->register('product_attribute_controller', fn($c) => new AttributeController(
      $c->get('product_attribute_data_helper'),
      $c->get('api_response_builder'),
      $c->get('logger')
    ));

    $container->register('product_attribute_api_registrar', fn($c) => new AttributeApiRegistrar(
      $c->get('product_attribute_controller')
    ));

    // =========================================================================
    // FEATURE: TAGS
    // =========================================================================

    $container->register('tag_translation_model', fn($c) => new TagTranslationModel($c->get('language_manager')));
    $container->register('tag_translations_admin_service', fn($c) => new TagTranslationsAdminService($c->get('language_manager')));
    $container->register('tag_wp_api_service', fn($c) => new TagWPApiService($c->get('tag_translation_model'), $c->get('language_manager')));
    $container->register('tag_translations_service', fn($c) => new TagTranslationsService($c->get('tag_translations_admin_service'), $c->get('tag_wp_api_service')));
  }
}
