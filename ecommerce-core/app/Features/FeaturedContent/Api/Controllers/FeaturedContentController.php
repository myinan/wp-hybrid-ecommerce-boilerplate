<?php

namespace App\Features\FeaturedContent\Api\Controllers;

use App\Shared\Api\Response\ApiResponseBuilder;
use WP_REST_Request;
use WC_Product_Query;

if (!defined('ABSPATH')) {
  exit;
}

class FeaturedContentController
{
  private ApiResponseBuilder $response;

  public function __construct(ApiResponseBuilder $response)
  {
    $this->response = $response;
  }

  /**
   * Fetch IDs for featured products, categories, and tags.
   */
  public function getItems(WP_REST_Request $request)
  {
    // 1. Fetch Featured Products (Native WooCommerce functionality)
    $productQuery = new WC_Product_Query([
      'limit' => -1,
      'status' => 'publish',
      'featured' => true,
      'return' => 'ids',
    ]);
    $productIds = $productQuery->get_products();

    // 2. Fetch Featured Categories (ACF meta 'is_featured')
    $categoryIds = get_terms([
      'taxonomy'   => 'product_cat',
      'hide_empty' => true,
      'fields'     => 'ids',
      'meta_query' => [
        [
          'key'   => 'is_featured',
          'value' => '1',
          'compare' => '='
        ]
      ]
    ]);

    // 3. Fetch Featured Tags (ACF meta 'is_featured')
    $tagIds = get_terms([
      'taxonomy'   => 'product_tag',
      'hide_empty' => true,
      'fields'     => 'ids',
      'meta_query' => [
        [
          'key'   => 'is_featured',
          'value' => '1',
          'compare' => '='
        ]
      ]
    ]);

    $data = [
      'product_ids'  => is_array($productIds) ? array_map('intval', $productIds) : [],
      'category_ids' => is_array($categoryIds) ? array_map('intval', $categoryIds) : [],
      'tag_ids'      => is_array($tagIds) ? array_map('intval', $tagIds) : [],
    ];

    // Allow client themes to inject other featured content (e.g. 'brand_ids')
    $data = apply_filters('ecommerce_core_featured_content_ids', $data);

    return $this->response->success($data);
  }
}
