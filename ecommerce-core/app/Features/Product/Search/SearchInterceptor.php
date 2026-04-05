<?php

namespace App\Features\Product\Search;

use App\Features\Product\Search\Domain\SearchEngine;
use WP_Query;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Intercepts Store API product queries to inject Relevanssi results.
 */
class SearchInterceptor
{
  private SearchEngine $searchEngine;
  private bool $isProcessing = false;

  public function __construct(SearchEngine $searchEngine)
  {
    // Master Kill-Switch: Allow client themes to completely disable this feature
    if (!apply_filters('ecommerce_core_enable_search_feature', true)) {
      return;
    }

    $this->searchEngine = $searchEngine;
    // Priority 20 ensures we run after Store API has setup the query vars
    add_action('pre_get_posts', [$this, 'interceptStoreApiSearch'], 20);
  }

  public function interceptStoreApiSearch(WP_Query $query): void
  {
    // 1. Guard Clauses
    // Prevent recursion and don't run in Admin
    if ($this->isProcessing || is_admin()) return;

    // Strict Context Check: Only run on REST API calls
    if (!defined('REST_REQUEST') || !REST_REQUEST) return;

    // Allow client themes to selectively disable the interceptor for a specific query
    if (!apply_filters('ecommerce_core_enable_search_interceptor', true, $query)) return;

    $requestUri = $_SERVER['REQUEST_URI'] ?? '';

    // Determine if this is a route we should intercept
    $isStoreApiProductRoute = (strpos($requestUri, '/wc/store/') !== false && strpos($requestUri, '/products') !== false);

    // Allow client themes to add custom REST API routes that should trigger Relevanssi interception
    if (!apply_filters('ecommerce_core_is_search_intercept_route', $isStoreApiProductRoute, $requestUri)) return;

    // 2. Extract Search Term
    // Store API uses 'search', Standard WP uses 's'
    $storeApiSearchTerm = $query->get('search');
    $stdSearchTerm = $query->get('s');
    $term = !empty($storeApiSearchTerm) ? $storeApiSearchTerm : $stdSearchTerm;

    // If no search term, let default logic handle it
    if (empty($term)) return;

    // 3. Execution
    $this->isProcessing = true;

    // Delegate "How to search" logic to Domain Service
    $matchedIds = $this->searchEngine->searchIds($term);

    // 4. Modify Main Query with Results
    if (empty($matchedIds)) {
      $query->set('post__in', [0]); // Force empty result safely
    } else {
      $query->set('post__in', $matchedIds);
      $query->set('orderby', 'post__in'); // Keep Relevanssi relevance order
      $query->set('order', 'ASC');
    }

    // Neutralize default WP search so it doesn't filter our ID list again
    $query->set('search', '');
    $query->set('s', '');

    $this->isProcessing = false;
  }
}
