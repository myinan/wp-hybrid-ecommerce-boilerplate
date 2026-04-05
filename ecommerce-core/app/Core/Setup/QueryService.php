<?php

namespace App\Core\Setup;

if (!defined('ABSPATH')) {
  exit;
}

/**
 * Handles adjustments to the main WordPress queries.
 */
class QueryService
{
  public function __construct()
  {
    add_action('pre_get_posts', [$this, 'adjustArchiveQueries']);
  }

  public function adjustArchiveQueries(\WP_Query $query): void
  {
    if (is_admin() || !$query->is_main_query()) {
      return;
    }

    $postType = $query->get('post_type');

    // Determine post type string safely
    if (is_array($postType) && !empty($postType)) {
      $postTypeString = $postType[0];
    } elseif (is_string($postType)) {
      $postTypeString = $postType;
    } else {
      $postTypeString = $query->is_home() ? 'post' : '';
    }

    // Default arguments map
    $defaultArgsMap = [
      'hizmet' => ['posts_per_page' => 8, 'orderby' => 'menu_order', 'order' => 'ASC'],
      'proje'  => ['posts_per_page' => 12, 'orderby' => 'menu_order', 'order' => 'ASC'],
      'post'   => ['posts_per_page' => 6, 'orderby' => 'menu_order', 'order' => 'ASC'],
    ];

    $argsToApply = isset($defaultArgsMap[$postTypeString]) ? $defaultArgsMap[$postTypeString] : [];

    // Allow the client theme to intercept and modify these query arguments
    /**
     * Filters the WP_Query arguments applied to archive pages.
     *
     * @param array     $argsToApply    The arguments to set (e.g., ['posts_per_page' => 12]).
     * @param string    $postTypeString The current post type being queried.
     * @param \WP_Query $query          The current WP_Query object instance.
     */
    $argsToApply = apply_filters('ecommerce_core_archive_query_args', $argsToApply, $postTypeString, $query);

    if (!empty($argsToApply) && is_array($argsToApply)) {
      foreach ($argsToApply as $key => $value) {
        $query->set($key, $value);
      }
    }
  }
}
