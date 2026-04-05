<?php

namespace App\Features\Product;

use App\Core\DI\DIContainer;

// Import Shared Helpers
use App\Features\Product\Shared\ProductAttributeDataHelper;

// Import Related Products Services
use App\Features\Product\StoreApiExtensions\ProductRelated\Api\RelatedProductsStoreApiExtender;
use App\Features\Product\StoreApiExtensions\ProductRelated\RelatedProductsService;

// Import Enriched Attributes Services
use App\Features\Product\StoreApiExtensions\ProductEnrichedAttributes\Api\EnrichedAttributesStoreApiExtender;
use App\Features\Product\StoreApiExtensions\ProductEnrichedAttributes\EnrichedAttributesService;

// Import Variation Attribute Mappings Services
use App\Features\Product\StoreApiExtensions\ProductVariationAttributeMappings\Api\VariationAttributeMappingsStoreApiExtender;
use App\Features\Product\StoreApiExtensions\ProductVariationAttributeMappings\VariationAttributeMappingsService;

// Import Default Variation Services
use App\Features\Product\StoreApiExtensions\ProductDefaultVariation\Api\DefaultVariationStoreApiExtender;
use App\Features\Product\StoreApiExtensions\ProductDefaultVariation\DefaultVariationService;

// Import Enriched Categories Services
use App\Features\Product\StoreApiExtensions\ProductEnrichedCategories\Api\EnrichedCategoriesStoreApiExtender;
use App\Features\Product\StoreApiExtensions\ProductEnrichedCategories\EnrichedCategoriesService;

// Import Enriched Tags Services
use App\Features\Product\StoreApiExtensions\ProductEnrichedTags\Api\EnrichedTagsStoreApiExtender;
use App\Features\Product\StoreApiExtensions\ProductEnrichedTags\EnrichedTagsService;

// Import Product Translations Services
use App\Features\Product\StoreApiExtensions\ProductTranslations\Admin\ProductTranslationsAdminService;
use App\Features\Product\StoreApiExtensions\ProductTranslations\Api\TranslationsStoreApiExtender;
use App\Features\Product\StoreApiExtensions\ProductTranslations\Model\ProductTranslationModel;
use App\Features\Product\StoreApiExtensions\ProductTranslations\TranslationsService;

// Import Variation Gallery Services
use App\Features\Product\StoreApiExtensions\ProductVariationGallery\Admin\VariationGalleryAdminService;
use App\Features\Product\StoreApiExtensions\ProductVariationGallery\Api\VariationGalleryStoreApiExtender;
use App\Features\Product\StoreApiExtensions\ProductVariationGallery\Model\VariationGalleryModel;
use App\Features\Product\StoreApiExtensions\ProductVariationGallery\VariationGalleryService;

// Import Product Additional Info Services
use App\Features\Product\StoreApiExtensions\ProductAdditionalInfo\Api\AdditionalInfoStoreApiExtender;
use App\Features\Product\StoreApiExtensions\ProductAdditionalInfo\AdditionalInfoService;

// Import Product Batch Data Services
use App\Features\Product\ProductBatchData\Api\Controllers\ProductBatchController;
use App\Features\Product\ProductBatchData\Api\ProductBatchApiRegistrar;

// Import Batch Sorting Feature
use App\Features\Product\Admin\ProductBatchSorting\ProductBatchSortingAdminUI;
use App\Features\Product\Admin\ProductBatchSorting\ProductBatchSortingHandler;
use App\Features\Product\Admin\ProductBatchSorting\ProductBatchSortingService;

// Import Search Services
use App\Features\Product\Search\Domain\SearchEngine;
use App\Features\Product\Search\SearchInterceptor;
use App\Features\Product\Search\Domain\SearchLogRepository;
use App\Features\Product\Search\Admin\SearchLogAdminController;


// Import Store API Classes for Lazy Loading
use Automattic\WooCommerce\StoreApi\StoreApi;
use Automattic\WooCommerce\StoreApi\SchemaController;
use Automattic\WooCommerce\StoreApi\Schemas\V1\ProductSchema;

class ProductServiceProvider
{
  public function register(DIContainer $container): void
  {
    // Do not register any product-related services if WooCommerce is not active.
    if (!class_exists('WooCommerce')) {
      return;
    }

    // --- Shared Product Helpers ---
    $container->register('product_attribute_data_helper', function ($c) {
      return new ProductAttributeDataHelper(
        $c->get('data_translator')
      );
    });

    // --- Feature: Custom Product Search (Interceptor + Engine) ---
    $container->register('search_engine', function ($c) {
      return new SearchEngine(
        $c->get('logger') // Inject Logger
      );
    });

    $container->register('search_interceptor', function ($c) {
      return new SearchInterceptor(
        $c->get('search_engine')
      );
    });

    // --- Feature: Custom Search Logs UI (Admin) ---
    if (is_admin()) {
      $container->register('search_log_repository', function ($c) {
        return new SearchLogRepository(
          $c->get('logger') // Inject Logger
        );
      });

      $container->register('search_log_admin_controller', function ($c) {
        return new SearchLogAdminController(
          $c->get('search_log_repository')
        );
      });
    }

    // --- Sub-Feature: Related Products ---
    $container->register('related_products_api_extender', function ($c) {
      return new RelatedProductsStoreApiExtender();
    });
    $container->register('related_products_service', function ($c) {
      return new RelatedProductsService(
        $c->get('store_api_registry'),
        $c->get('related_products_api_extender')
      );
    });

    // --- Sub-Feature: Enriched Attributes ---
    $container->register('enriched_attributes_api_extender', function ($c) {
      return new EnrichedAttributesStoreApiExtender(
        $c->get('product_attribute_data_helper'),
        $c->get('logger') // Inject Logger
      );
    });
    $container->register('enriched_attributes_service', function ($c) {
      return new EnrichedAttributesService(
        $c->get('store_api_registry'),
        $c->get('enriched_attributes_api_extender')
      );
    });

    // --- Sub-Feature: Variation Attribute Mappings ---
    $container->register('variation_attribute_mappings_api_extender', function ($c) {
      return new VariationAttributeMappingsStoreApiExtender(
        $c->get('product_attribute_data_helper')
      );
    });
    $container->register('variation_attribute_mappings_service', function ($c) {
      return new VariationAttributeMappingsService(
        $c->get('store_api_registry'),
        $c->get('variation_attribute_mappings_api_extender')
      );
    });

    // --- Sub-Feature: Default Variation ---
    $container->register('default_variation_api_extender', function ($c) {
      return new DefaultVariationStoreApiExtender(
        $c->get('product_attribute_data_helper'),
        $c->get('logger') // Inject Logger
      );
    });
    $container->register('default_variation_service', function ($c) {
      return new DefaultVariationService(
        $c->get('store_api_registry'),
        $c->get('default_variation_api_extender')
      );
    });

    // --- Sub-Feature: Enriched Categories ---
    $container->register('enriched_categories_api_extender', function ($c) {
      return new EnrichedCategoriesStoreApiExtender(
        $c->get('data_translator')
      );
    });
    $container->register('enriched_categories_service', function ($c) {
      return new EnrichedCategoriesService(
        $c->get('store_api_registry'),
        $c->get('enriched_categories_api_extender')
      );
    });

    // --- Sub-Feature: Enriched Tags ---
    $container->register('enriched_tags_api_extender', function ($c) {
      return new EnrichedTagsStoreApiExtender(
        $c->get('data_translator')
      );
    });
    $container->register('enriched_tags_service', function ($c) {
      return new EnrichedTagsService(
        $c->get('store_api_registry'),
        $c->get('enriched_tags_api_extender')
      );
    });

    // --- Sub-Feature: Product Translations ---
    $container->register('product_translation_model', function ($c) {
      return new ProductTranslationModel(
        $c->get('data_translator')
      );
    });

    $container->register('product_translations_admin_service', function ($c) {
      return new ProductTranslationsAdminService(
        $c->get('language_manager')
      );
    });

    $container->register('product_translations_api_extender', function ($c) {
      return new TranslationsStoreApiExtender(
        $c->get('product_translation_model'),
        $c->get('language_manager')
      );
    });

    $container->register('product_translations_service', function ($c) {
      return new TranslationsService(
        $c->get('store_api_registry'),
        $c->get('product_translations_api_extender'),
        $c->get('product_translations_admin_service')
      );
    });

    // --- Sub-Feature: Variation Gallery ---
    $container->register('variation_gallery_model', function ($c) {
      return new VariationGalleryModel();
    });

    $container->register('variation_gallery_admin_service', function ($c) {
      return new VariationGalleryAdminService(
        $c->get('variation_gallery_model'),
        $c->get('logger') // Inject Logger
      );
    });

    $container->register('variation_gallery_api_extender', function ($c) {
      return new VariationGalleryStoreApiExtender(
        $c->get('variation_gallery_model')
      );
    });

    $container->register('variation_gallery_service', function ($c) {
      return new VariationGalleryService(
        $c->get('store_api_registry'),
        $c->get('variation_gallery_api_extender'),
        $c->get('variation_gallery_admin_service')
      );
    });

    // --- Sub-Feature: Product Additional Info ---
    $container->register('product_additional_info_api_extender', function ($c) {
      return new AdditionalInfoStoreApiExtender();
    });
    $container->register('product_additional_info_service', function ($c) {
      return new AdditionalInfoService(
        $c->get('store_api_registry'),
        $c->get('product_additional_info_api_extender')
      );
    });

    // --- Sub-Feature: Product Batch Data (Generic fetch by IDs) ---
    $container->register('product_batch_controller', function ($c) {
      // Inject a lazy-loading closure to fetch the Store API schema safely.
      $schemaProvider = function () {
        return StoreApi::container()
          ->get(SchemaController::class)
          ->get(ProductSchema::IDENTIFIER);
      };

      return new ProductBatchController(
        $c->get('api_response_builder'),
        $c->get('product_translations_api_extender'),
        $c->get('enriched_attributes_api_extender'),
        $c->get('enriched_categories_api_extender'),
        $c->get('enriched_tags_api_extender'),
        $schemaProvider,
        $c->get('logger') // Inject Logger
      );
    });

    $container->register('product_batch_api_registrar', function ($c) {
      return new ProductBatchApiRegistrar(
        $c->get('product_batch_controller')
      );
    });

    // --- Sub-Feature: Product Batch Sorting (Admin) ---
    if (is_admin()) {
      $container->register('product_batch_sorting_admin_ui', function ($c) {
        return new ProductBatchSortingAdminUI();
      });
      $container->register('product_batch_sorting_handler', function ($c) {
        return new ProductBatchSortingHandler(
          $c->get('logger') // Inject Logger
        );
      });
      $container->register('product_batch_sorting_service', function ($c) {
        return new ProductBatchSortingService(
          $c->get('product_batch_sorting_admin_ui'),
          $c->get('product_batch_sorting_handler'),
          $c->get('ajax_registry')
        );
      });
    }
  }
}
