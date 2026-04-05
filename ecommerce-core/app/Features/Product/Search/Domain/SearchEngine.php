<?php

namespace App\Features\Product\Search\Domain;

use App\Shared\Logger\LoggerInterface;
use WP_Query;

if (!defined('ABSPATH')) {
  exit;
}

/**
 * Encapsulates the logic for performing a search using Relevanssi.
 */
class SearchEngine
{
  private LoggerInterface $logger;

  public function __construct(LoggerInterface $logger)
  {
    $this->logger = $logger;
  }

  /**
   * Performs a search using Relevanssi and returns matching Post IDs.
   *
   * @param string $term The search keyword.
   * @param int $limit Max results (default 500).
   * @return array List of Post IDs.
   */
  public function searchIds(string $term, int $limit = 500): array
  {
    // If Relevanssi isn't active, we can't perform a search via its engine.
    if (!function_exists('relevanssi_do_query')) {
      $this->logger->warning('SearchEngine: Relevanssi plugin is not active. Custom search disabled.');
      return [];
    }

    $args = [
      's'              => $term,
      'post_type'      => ['product', 'product_variation'],
      'posts_per_page' => $limit,
      'fields'         => 'ids',
      'relevanssi'     => true, // This trigger ensures Relevanssi processes the query and logs it automatically.
    ];

    // Allow client themes to modify search scope (e.g., adding 'post', 'page', or custom post types)
    $args = apply_filters('ecommerce_core_search_engine_query_args', $args, $term);

    $tempQuery = new WP_Query();
    $tempQuery->query_vars = $args;

    // Run the search via Relevanssi. 
    // This function handles the fuzzy logic and relevance sorting.
    try {
      \relevanssi_do_query($tempQuery);
    } catch (\Exception $e) {
      $this->logger->error('SearchEngine: Relevanssi query failed.', ['error' => $e->getMessage()]);
      return [];
    }

    $results = !empty($tempQuery->posts) ? array_map('intval', $tempQuery->posts) : [];

    // Allow client themes to intercept and filter the final resulting IDs
    return apply_filters('ecommerce_core_search_engine_results', $results, $term, $args);
  }
}
