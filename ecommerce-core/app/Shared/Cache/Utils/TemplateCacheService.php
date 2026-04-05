<?php

namespace App\Shared\Cache\Utils;

use App\Shared\Cache\CacheInterface;
use WP_Query;

/**
 * Service to find and cache Page IDs based on their Page Template.
 * Prevents expensive meta queries on every request by caching the result.
 */
class TemplateCacheService
{
  private CacheInterface $cache;

  /**
   * Constructor.
   * @param CacheInterface $cache The cache service.
   */
  public function __construct(CacheInterface $cache)
  {
    $this->cache = $cache;
  }

  /**
   * Find a Page ID by its template file path.
   *
   * @param string $template   The relative path to the template (e.g., 'app/templates/contact.php').
   * @param string $cacheGroup The cache group to use. Defaults to 'page_templates' (defined in cache-rules.php).
   * @return int The Page ID, or 0 if not found.
   */
  public function getPageIdByTemplate(string $template, string $cacheGroup = 'page_templates'): int
  {
    // Use a hash of the template path as the key
    $key = md5($template);

    // Check Cache (Group: 'page_templates' by default)
    $page_id = $this->cache->get($key, $cacheGroup);

    if ($page_id === false) {
      // Cache Miss: Run the DB Query to find the page using this template
      $queryArgs = [
        'post_type'              => 'page',
        'meta_key'               => '_wp_page_template',
        'meta_value'             => $template,
        'posts_per_page'         => 1,
        'fields'                 => 'ids',
        'no_found_rows'          => true,
        'update_post_meta_cache' => false,
        'update_post_term_cache' => false,
      ];

      // Filter: Allow themes to modify the WP_Query args used to find template IDs
      $queryArgs = apply_filters('ecommerce_core_template_cache_query_args', $queryArgs, $template);

      $query = new \WP_Query($queryArgs);

      $page_id = !empty($query->posts) ? (int) $query->posts[0] : 0;

      // Store in Cache (Default: 1 week, cleared on page save via cache-rules.php)
      $this->cache->set($key, $page_id, WEEK_IN_SECONDS, $cacheGroup);
    }

    // Filter: Allow themes to override the final resolved page ID
    return (int) apply_filters('ecommerce_core_template_cache_result', $page_id, $template);
  }
}
