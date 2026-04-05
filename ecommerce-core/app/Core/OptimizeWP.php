<?php

namespace App\Core;

if (!defined('ABSPATH')) {
  exit;
}

/**
 * WordPress Core Optimization Service
 */
class OptimizeWP
{
  public function __construct()
  {
    // Master kill-switch
    if (!apply_filters('ecommerce_core_optimize_wp_enabled', true)) {
      return;
    }
    $this->initializeHooks();
  }

  private function initializeHooks(): void
  {
    if (!is_admin()) {
      add_action('wp_enqueue_scripts', [$this, 'dequeueJquery'], 100);
      add_action('wp_enqueue_scripts', [$this, 'dequeueJqueryMigrate'], 100);
      add_action('wp_enqueue_scripts', [$this, 'dequeueTargetedWpStyles'], 100);

      remove_action('wp_enqueue_scripts', 'wp_enqueue_global_styles');
      remove_action('wp_footer', 'wp_enqueue_global_styles', 1);
      add_filter('wp_img_tag_add_auto_sizes', '__return_false');
      remove_action('wp_footer', 'wp_print_speculation_rules');

      add_filter('style_loader_src', [$this, 'removeQueryStringsFromSrc'], 15, 2);
      add_filter('script_loader_src', [$this, 'removeQueryStringsFromSrc'], 15, 2);
    }

    add_action('init', [$this, 'removeHeadLinks']);
    add_action('init', [$this, 'disableEmojis']);
    remove_action('wp_body_open', 'wp_global_styles_render_svg_filters');
  }

  public function dequeueJquery(): void
  {
    // Allow themes to force jQuery to load
    if (apply_filters('ecommerce_core_dequeue_jquery', true)) {
      if (!is_admin() && !wp_doing_ajax() && !current_user_can('manage_options')) {
        wp_deregister_script('jquery');
      }
    }
  }

  public function dequeueJqueryMigrate(): void
  {
    if (apply_filters('ecommerce_core_dequeue_jquery_migrate', true)) {
      if (!is_admin() && !wp_doing_ajax() && !current_user_can('manage_options')) {
        wp_deregister_script('jquery-migrate');
      }
    }
  }

  public function dequeueTargetedWpStyles(): void
  {
    if (!is_admin()) {
      $styles = apply_filters('ecommerce_core_wp_styles_to_remove', [
        'wp-block-library',
        'classic-theme-styles',
        'global-styles'
      ]);
      foreach ($styles as $style) {
        wp_dequeue_style($style);
      }
    }
  }

  public function removeHeadLinks(): void
  {
    remove_action('wp_head', 'feed_links', 2);
    remove_action('wp_head', 'feed_links_extra', 3);
  }

  public function disableEmojis(): void
  {
    if (!apply_filters('ecommerce_core_disable_emojis', true)) return;

    remove_action('wp_head', 'print_emoji_detection_script', 7);
    remove_action('admin_print_scripts', 'print_emoji_detection_script');
    remove_action('wp_print_styles', 'print_emoji_styles');
    remove_action('admin_print_styles', 'print_emoji_styles');
    remove_filter('the_content_feed', 'wp_staticize_emoji');
    remove_filter('comment_text_rss', 'wp_staticize_emoji');
    remove_filter('wp_mail', 'wp_staticize_emoji_for_email');
    add_filter('tiny_mce_plugins', [$this, 'disableEmojisTinymce']);
    add_filter('wp_resource_hints', [$this, 'disableEmojisRemoveDnsPrefetch'], 10, 2);
  }

  public function disableEmojisTinymce(array $plugins): array
  {
    if (is_array($plugins)) {
      return array_diff($plugins, ['wpemoji']);
    }
    return [];
  }

  public function disableEmojisRemoveDnsPrefetch(array $urls, string $relation_type): array
  {
    if ('dns-prefetch' === $relation_type) {
      $emojiSvgUrl = apply_filters('emoji_svg_url', 'https://s.w.org/images/core/emoji/14.0.0/svg/');
      $urls = array_diff($urls, [$emojiSvgUrl]);
    }
    return $urls;
  }

  public function removeQueryStringsFromSrc(string $src, string $handle): string
  {
    if (strpos($src, 'ver=')) {
      $src = remove_query_arg('ver', $src);
    }
    return $src;
  }
}
