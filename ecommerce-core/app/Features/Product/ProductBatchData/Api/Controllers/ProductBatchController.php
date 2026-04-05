<?php

namespace App\Features\Product\ProductBatchData\Api\Controllers;

use App\Shared\Api\Response\ApiResponseBuilder;
use App\Shared\Logger\LoggerInterface;
use Automattic\WooCommerce\StoreApi\Schemas\V1\ProductSchema;
use WP_REST_Request;

// Extenders
use App\Features\Product\StoreApiExtensions\ProductTranslations\Api\TranslationsStoreApiExtender;
use App\Features\Product\StoreApiExtensions\ProductEnrichedAttributes\Api\EnrichedAttributesStoreApiExtender;
use App\Features\Product\StoreApiExtensions\ProductEnrichedCategories\Api\EnrichedCategoriesStoreApiExtender;
use App\Features\Product\StoreApiExtensions\ProductEnrichedTags\Api\EnrichedTagsStoreApiExtender;

if (!defined('ABSPATH')) {
  exit;
}

class ProductBatchController
{
  private ApiResponseBuilder $response;
  private $productSchemaProvider;
  private ?ProductSchema $productSchema = null;
  private LoggerInterface $logger;

  // Injected Extenders
  private TranslationsStoreApiExtender $translationsExtender;
  private EnrichedAttributesStoreApiExtender $attributesExtender;
  private EnrichedCategoriesStoreApiExtender $categoriesExtender;
  private EnrichedTagsStoreApiExtender $tagsExtender;

  public function __construct(
    ApiResponseBuilder $response,
    TranslationsStoreApiExtender $translationsExtender,
    EnrichedAttributesStoreApiExtender $attributesExtender,
    EnrichedCategoriesStoreApiExtender $categoriesExtender,
    EnrichedTagsStoreApiExtender $tagsExtender,
    callable $productSchemaProvider,
    LoggerInterface $logger
  ) {
    $this->response = $response;
    $this->translationsExtender = $translationsExtender;
    $this->attributesExtender = $attributesExtender;
    $this->categoriesExtender = $categoriesExtender;
    $this->tagsExtender = $tagsExtender;
    $this->productSchemaProvider = $productSchemaProvider;
    $this->logger = $logger;
  }

  private function getProductSchema(): ProductSchema
  {
    if ($this->productSchema === null) {
      $this->productSchema = ($this->productSchemaProvider)();
    }
    return $this->productSchema;
  }

  public function getItems(WP_REST_Request $request)
  {
    $includeParam = $request->get_param('include');
    if (empty($includeParam)) {
      return $this->response->success([]);
    }

    $ids = array_map('intval', explode(',', $includeParam));
    $ids = array_filter($ids);

    if (empty($ids)) {
      return $this->response->success([]);
    }

    try {
      $productSchema = $this->getProductSchema();
    } catch (\Exception $e) {
      $this->logger->critical('ProductBatchController: Store API Schema unavailable.', ['error' => $e->getMessage()]);
      return $this->response->error('store_api_unavailable', 'Store API unavailable', 500);
    }

    $items = [];

    foreach ($ids as $id) {
      $product = wc_get_product($id);

      if (!$product || !in_array($product->get_status(), apply_filters('ecommerce_core_product_batch_allowed_statuses', ['publish']))) {
        continue;
      }

      // 1. Get Standard Data from Store API Schema
      $data = (array) $productSchema->get_item_response($product);

      // 2. Variation Enrichment
      if ($product->is_type('variation')) {
        $parentId = $product->get_parent_id();
        $parentProduct = wc_get_product($parentId);

        if ($parentProduct) {
          if (!isset($data['extensions'])) {
            $data['extensions'] = [];
          } else {
            $data['extensions'] = (array) $data['extensions'];
          }

          // A. Parent Translations
          $data['extensions']['product_translations'] = $this->translationsExtender->extendProductData($parentProduct);

          // B. Variation Attributes
          $data['extensions']['enriched_attributes'] = $this->attributesExtender->extendCartItemData(['data' => $product]);

          // C. Parent Categories
          $data['extensions']['enriched_categories'] = $this->categoriesExtender->extendProductData($parentProduct);

          // D. Parent Tags
          $data['extensions']['enriched_tags'] = $this->tagsExtender->extendProductData($parentProduct);

          // E. Parent Brands
          $brandTerms = get_the_terms($parentId, 'product_brand');
          $brands = [];
          if ($brandTerms && !is_wp_error($brandTerms)) {
            foreach ($brandTerms as $term) {
              $brands[] = [
                'id'   => $term->term_id,
                'name' => $term->name,
                'slug' => $term->slug,
                'link' => get_term_link($term->term_id, 'product_brand'),
              ];
            }
          }
          $data['brands'] = apply_filters('ecommerce_core_product_batch_item_brands', $brands, $parentProduct);

          // Allow custom enrichment specifically for variations
          $data = apply_filters('ecommerce_core_product_batch_variation_data', $data, $product, $parentProduct);
        }
      }

      // 3. Final item filtering (Allows client theme to inject custom fields for both simple and variations)
      $items[] = apply_filters('ecommerce_core_product_batch_item_data', $data, $product);
    }

    return $this->response->success($items);
  }
}
