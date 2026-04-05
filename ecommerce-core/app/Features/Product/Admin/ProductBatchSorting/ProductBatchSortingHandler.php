<?php

namespace App\Features\Product\Admin\ProductBatchSorting;

use App\Shared\Ajax\AbstractAjaxHandler;
use App\Shared\Logger\LoggerInterface;
use WP_Query;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

class ProductBatchSortingHandler extends AbstractAjaxHandler
{
  // Property $logger is inherited from AbstractAjaxHandler as protected.
  // We do not redeclare it here to avoid Access Level Fatal Error.

  public function __construct(LoggerInterface $logger)
  {
    $this->logger = $logger;
  }

  public function getAction(): string
  {
    return 'batch_sort_category_to_top';
  }

  public function handle(): void
  {
    if (!current_user_can('edit_products')) {
      $this->logger->warning('ProductBatchSorting: Permission denied.', ['user_id' => get_current_user_id()]);
      $this->sendError(['message' => 'Yetki reddedildi.']);
    }

    if (!$this->verifyNonce($this->getPostValue('nonce'), 'batch_sort_products_nonce')) {
      $this->logger->warning('ProductBatchSorting: Nonce verification failed.');
      $this->sendError(['message' => 'Güvenlik doğrulaması başarısız.']);
    }

    try {
      $this->reorderEntireCatalogByCategory();
      $this->clearAllCaches();
      $this->sendSuccess(['message' => 'Katalog başarıyla yeniden sıralandı.']);
    } catch (\Exception $e) {
      $this->logger->error('ProductBatchSorting: Exception during sorting.', ['error' => $e->getMessage()]);
      $this->sendError(['message' => $e->getMessage()]);
    }
  }

  /**
   * Reorders all products based on the menu_order of their categories.
   */
  private function reorderEntireCatalogByCategory(): void
  {
    // 1. Get all categories ordered by their menu_order
    $categoryArgs = [
      'taxonomy'   => 'product_cat',
      'hide_empty' => false,
      'meta_key'   => 'order',
      'orderby'    => 'meta_value_num',
      'order'      => 'ASC',
    ];

    // Allow theme to modify which categories are processed or the order they are retrieved
    $categoryArgs = apply_filters('ecommerce_core_batch_sorting_category_query_args', $categoryArgs);

    $categories = get_terms($categoryArgs);

    $orderedProductIds = [];
    $processedIds = [];

    // 2. Iterate through sorted categories and gather product IDs
    foreach ($categories as $cat) {
      $productArgs = [
        'post_type'      => 'product',
        'posts_per_page' => -1,
        'post_status'    => ['publish', 'private', 'draft'],
        'fields'         => 'ids',
        'tax_query'      => [
          [
            'taxonomy'         => 'product_cat',
            'field'            => 'term_id',
            'terms'            => $cat->term_id,
            'include_children' => false,
          ]
        ],
        'orderby' => 'date',
        'order'   => 'DESC' // Secondary sort: Newest products within the category first
      ];

      // Allow theme to change the secondary sort (e.g. Price or Title within the category)
      $productArgs = apply_filters('ecommerce_core_batch_sorting_product_query_args', $productArgs, $cat);

      $query = new WP_Query($productArgs);

      foreach ($query->posts as $id) {
        if (!in_array($id, $processedIds)) {
          $orderedProductIds[] = $id;
          $processedIds[] = $id;
        }
      }
    }

    // 3. Find any products that might not have a category assigned
    $remainingArgs = [
      'post_type'      => 'product',
      'posts_per_page' => -1,
      'post_status'    => ['publish', 'private', 'draft'],
      'fields'         => 'ids',
      'post__not_in'   => !empty($orderedProductIds) ? $orderedProductIds : [0],
    ];

    $remainingArgs = apply_filters('ecommerce_core_batch_sorting_remaining_products_args', $remainingArgs);

    $remainingQuery = new WP_Query($remainingArgs);

    $finalFullList = array_merge($orderedProductIds, $remainingQuery->posts);

    // Allow theme to modify the final list of IDs before the database update
    $finalFullList = apply_filters('ecommerce_core_batch_sorting_final_id_list', $finalFullList);

    // 4. Perform the SQL Batch Update
    $this->executeBatchUpdate($finalFullList);
  }

  private function executeBatchUpdate(array $fullList): void
  {
    global $wpdb;
    $chunks = array_chunk($fullList, 500);

    foreach ($chunks as $chunkIndex => $ids) {
      $caseStatements = [];
      $placeholders = [];

      foreach ($ids as $relativeOrder => $productId) {
        $actualOrder = ($chunkIndex * 500) + $relativeOrder;
        $caseStatements[] = "WHEN %d THEN %d";
        $placeholders[] = (int) $productId;
        $placeholders[] = (int) $actualOrder;
      }

      $wherePlaceholders = array_map('intval', $ids);
      $finalArgs = array_merge($placeholders, $wherePlaceholders);

      $query = "UPDATE {$wpdb->posts} SET menu_order = CASE ID " .
        implode(' ', $caseStatements) .
        " END WHERE ID IN (" . implode(',', array_fill(0, count($ids), '%d')) . ")";

      $result = $wpdb->query($wpdb->prepare($query, $finalArgs));

      if ($result === false) {
        $this->logger->critical('ProductBatchSorting: Database update failed.', [
          'chunk_index' => $chunkIndex,
          'db_error' => $wpdb->last_error
        ]);
        throw new \Exception('Database error occurred during sorting.');
      }
    }

    do_action('ecommerce_core_after_batch_sorting_update', $fullList);
  }

  private function clearAllCaches(): void
  {
    global $wpdb;
    if (function_exists('wc_delete_product_transients')) {
      wc_delete_product_transients();
    }
    $wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_wc_product_loop%'");
    if (function_exists('wp_cache_flush')) {
      wp_cache_flush();
    }
  }
}
