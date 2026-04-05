<?php

if (!defined('ABSPATH')) {
  exit;
}

/**
 * Configuration for the ThemeCacheManager.
 *
 * This file defines "Cache Groups". Each group represents a logical set of cached data
 * (e.g., the home page HTML, the category tree structure) and defines when that data
 * should be considered stale and cleared.
 *
 * Format:
 * 'group_name' => [
 *    'base_key' => 'string', // The prefix used for transients. The final key is base_key + '_' + unique_id (e.g., lang code).
 *    'invalidation_hooks' => [
 *       'hook_name' => [args] // The WP action that triggers a flush of this group.
 *                             // Args: 
 *                             //   'check_options_page' => true : checks if arg1 is 'options'
 *                             //   'taxonomy' => 'slug' : checks if arg2 matches this taxonomy (for clean_term_cache)
 *    ]
 * ]
 */
return [
  // --- 1. Page Content Caching ---
  // Used for generic page content or specific partials if we decide to cache them individually.
  'page_content' => [
    'base_key' => 'theme_page_content',
    'invalidation_hooks' => [
      // Clear when any post/page is saved/updated
      'save_post'     => [],
      // Clear when theme options are saved (affects global header/footer content)
      'acf/save_post' => ['check_options_page' => true],
    ],
  ],

  // --- 2. Product Category Tree ---
  // Stores the complex hierarchical structure of product categories.
  // Calculating this (with translations and active states) is expensive, so we cache it heavily.
  'product_cat_tree' => [
    'base_key' => 'theme_product_cat_tree',
    'invalidation_hooks' => [
      // 'clean_term_cache' covers create, edit, delete, AND meta updates (like menu_order reordering).
      // We filter by taxonomy 'product_cat' to avoid clearing on tag updates etc.
      'clean_term_cache'   => ['taxonomy' => 'product_cat'],

      // Clear on options save, in case category translations (ACF fields on terms) are updated via a different screen
      'acf/save_post'      => ['check_options_page' => true],
    ],
  ],

  // --- 3. Page Template IDs ---
  // Maps template filenames (e.g., 'archive-services.php') to specific Page IDs.
  // Used by ThemeSetup to highlight menu items correctly for CPT archives.
  'page_templates' => [
    'base_key' => 'theme_page_id_for',
    'invalidation_hooks' => [
      // When a page is saved, its template might change, or a new page might claim a template.
      'save_post_page' => [],
    ],
  ],

  // --- 4. Full Page HTML: Home ---
  // Caches the entire rendered HTML of the Homepage template.
  'home_page' => [
    'base_key' => 'theme_home_html',
    'invalidation_hooks' => [
      // Invalidate when ANY post is saved, because the homepage likely displays "Recent Posts" or "Recent Projects".
      'save_post'     => [],
      // Invalidate when Theme Settings change (Header/Footer/Contact info updates).
      'acf/save_post' => ['check_options_page' => true],
    ],
  ],

  // --- 5. Full Page HTML: About ---
  // Caches the entire rendered HTML of the About template.
  'about_page' => [
    'base_key' => 'theme_about_html',
    'invalidation_hooks' => [
      // Invalidate when any post/page is saved.
      'save_post'     => [],
      // Invalidate when Theme Settings change.
      'acf/save_post' => ['check_options_page' => true],
    ],
  ],

  // --- 6. Footer Data (Menus, Options, Contact Info) ---
  // Calculated once per language.
  'footer_data' => [
    'base_key' => 'theme_footer_data',
    'invalidation_hooks' => [
      'wp_update_nav_menu' => [], // Clear when menus change structure
      'acf/save_post'      => ['check_options_page' => true], // Clear when theme options change
      'save_post_page'     => [], // Clear when a page is updated (e.g. title translations changed)
    ],
  ],

  // --- 7. Sidebar Recent Posts Lists ---
  // Caches the DB query results for "Recent Services", "Recent Projects", etc.
  'sidebar_data' => [
    'base_key' => 'theme_sidebar_list',
    'invalidation_hooks' => [
      'save_post' => [], // Whenever any post is added/updated, the "Recent" list might change
    ],
  ],

  // --- 8. Navigation Menus ---
  // Caches the HTML output of wp_nav_menu. 
  // Invalidated whenever menus are updated or posts (titles) change.
  'nav_menus' => [
    'base_key' => 'theme_nav_menu',
    'invalidation_hooks' => [
      'wp_update_nav_menu' => [], // Menu structure changed
      'save_post'          => [], // A post/page title might have changed
      'acf/save_post'      => [], // Translations might have changed
    ],
  ],
];
