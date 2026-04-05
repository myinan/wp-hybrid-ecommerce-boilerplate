<?php

namespace App\Partials\PostContent;

use App\Shared\Lang\DataTranslator;
use App\Shared\Lang\StaticTranslator\StaticTranslatorInterface;
use App\Shared\Cache\Utils\TemplateCacheService;
use WP_Query;

/**
 * Provides prepared data arrays for post-specific flexible content partials.
 */
class PostPartialsDataProvider
{
  private DataTranslator $dataTranslator;
  private TemplateCacheService $templateCache;
  private StaticTranslatorInterface $translator;

  public function __construct(
    DataTranslator $dataTranslator,
    TemplateCacheService $templateCache,
    StaticTranslatorInterface $translator
  ) {
    $this->dataTranslator = $dataTranslator;
    $this->templateCache = $templateCache;
    $this->translator = $translator;
  }

  // --- PRIVATE HELPER METHODS ---

  /**
   * Gets the translated title for any post object.
   *
   * @param int $post_id The post ID.
   * @return string The translated title or the default title.
   */
  private function getTranslatedTitle(int $post_id): string
  {
    $translated_title = $this->dataTranslator->getField('page_title', $post_id);
    return !empty($translated_title) ? $translated_title : get_the_title($post_id);
  }

  /**
   * Robustly extracts an image URL from various ACF return formats.
   * Handles: URL string, Image Array, or Attachment ID.
   *
   * @param mixed $fieldValue The value returned by get_field() or get_sub_field().
   * @return string The image URL or empty string.
   */
  private function resolveImageUrl($fieldValue): string
  {
    if (empty($fieldValue)) {
      return '';
    }

    // Case 1: It's already a URL string
    if (is_string($fieldValue)) {
      return $fieldValue;
    }

    // Case 2: It's an ACF Image Array (Standard 'Image Object' return format)
    if (is_array($fieldValue) && isset($fieldValue['url'])) {
      return $fieldValue['url'];
    }

    // Case 3: It's an Attachment ID (Integer)
    if (is_numeric($fieldValue)) {
      $url = wp_get_attachment_url((int)$fieldValue);
      return $url !== false ? $url : '';
    }

    return '';
  }

  /**
   * Generic method for client themes to fetch data for their custom post layouts.
   * This acts as a hook point for the theme to inject its own logic.
   *
   * @param string $layoutName The ACF layout name (e.g. 'client_custom_section')
   * @return array
   */
  public function getCustomLayoutData(string $layoutName): array
  {
    return apply_filters('ecommerce_core_post_content_custom_data', [], $layoutName, $this);
  }

  // --- DATA PROVIDER METHODS ---

  /**
   * Gathers all necessary data for the sidebar on single post/CPT pages.
   */
  public function getPostSidebarData(): array
  {
    $current_post_id = get_the_ID();
    $post_type = get_post_type($current_post_id);

    // Fetch recent posts for the sidebar
    $all_posts_query = new WP_Query([
      'post_type'      => $post_type,
      'posts_per_page' => 6,
      'orderby'        => 'date',
      'order'          => 'DESC',
      'post_status'    => 'publish',
      'no_found_rows'  => true,
    ]);

    $all_posts = [];
    if ($all_posts_query->have_posts()) {
      foreach ($all_posts_query->posts as $post) {
        $all_posts[] = [
          'id'    => $post->ID,
          'title' => $this->getTranslatedTitle($post->ID),
          'url'   => get_permalink($post->ID),
        ];
      }
    }

    // Optimized Contact Page Lookup
    $contactPageId = $this->templateCache->getPageIdByTemplate('app/templates/contact.php');
    $contactUrl = $contactPageId ? get_permalink($contactPageId) : '#';

    // Determine Translated Nav Title
    $nav_title = '';

    switch ($post_type) {
      case 'hizmet':
        $val = $this->translator->get('postSidebar.otherServices');
        // If translation key is missing (returns key), use English fallback
        $nav_title = ($val !== 'postSidebar.otherServices') ? $val : 'Other Services';
        break;
      case 'proje':
        $val = $this->translator->get('postSidebar.otherProjects');
        $nav_title = ($val !== 'postSidebar.otherProjects') ? $val : 'Other Projects';
        break;
      default:
        $val = $this->translator->get('postSidebar.recentPosts');
        $nav_title = ($val !== 'postSidebar.recentPosts') ? $val : 'Recent Posts';
        break;
    }

    $data = [
      'currentPostId' => $current_post_id,
      'otherPosts' => $all_posts,
      'contactUrl' => $contactUrl,
      'navTitle' => $nav_title,
      'helpBox' => [
        'backgroundImage' => $this->resolveImageUrl(get_field('sidebar_help_bg_image', 'option')),
        'icon' => $this->resolveImageUrl(get_field('sidebar_help_icon', 'option')),
        'title' => $this->dataTranslator->getOption('sidebar_help_title'),
        'text' => $this->dataTranslator->getOption('sidebar_help_text'),
        'buttonText' => $this->dataTranslator->getOption('sidebar_help_button_text'),
      ]
    ];

    return apply_filters('ecommerce_core_post_content_data_sidebar', $data);
  }

  /**
   * Gathers data for the main post banner.
   */
  public function getPostBannerData(): array
  {
    $post_id = get_the_ID();
    $post_type = get_post_type($post_id);

    // --- Title Logic ---
    $displayTitle = $this->getTranslatedTitle($post_id);

    // --- Background Image Logic ---
    $banner_image_url = '';

    // 1. Priority: Specific ACF Override (Individual Post Setting)
    if (function_exists('get_field')) {
      $specific_image = get_field('post_banner_image', $post_id);
      $banner_image_url = $this->resolveImageUrl($specific_image);
    }

    // 2. Priority: Featured Image (Standard WP behavior)
    if (empty($banner_image_url) && has_post_thumbnail($post_id)) {
      $banner_image_url = get_the_post_thumbnail_url($post_id, 'full');
    }

    // 3. Priority: Global Fallback (Theme Settings -> Post Settings)
    if (empty($banner_image_url)) {
      $fallback_field_name = '';

      if ($post_type === 'hizmet') {
        $fallback_field_name = 'services_archive_banner_image';
      } elseif ($post_type === 'proje') {
        $fallback_field_name = 'projects_archive_banner_image';
      } elseif ($post_type === 'post') {
        $fallback_field_name = 'posts_archive_banner_image';
      }

      if ($fallback_field_name) {
        $global_image = get_field($fallback_field_name, 'option');
        $banner_image_url = $this->resolveImageUrl($global_image);
      }
    }

    // --- Breadcrumbs Logic ---

    // --- Home Breadcrumb ---
    $homePageId = get_option('page_on_front');
    $homeTitle = ($homePageId) ? $this->getTranslatedTitle($homePageId) : 'Home';

    $breadcrumbs = [
      ['title' => $homeTitle, 'url' => home_url('/')],
    ];

    // --- Archive Breadcrumb (Service or Project) ---
    if ($post_type === 'hizmet') {
      $archivePageTitle = 'Hizmetler'; // Default fallback title
      $archivePageUrl = get_post_type_archive_link('hizmet');

      $archivePageId = $this->templateCache->getPageIdByTemplate('app/templates/service/archive-services.php');

      if ($archivePageId) {
        $archivePageUrl = get_permalink($archivePageId);
        $archivePageTitle = $this->getTranslatedTitle($archivePageId);
      }

      $breadcrumbs[] = ['title' => $archivePageTitle, 'url' => $archivePageUrl];
    } elseif ($post_type === 'proje') {
      $archivePageTitle = 'Projeler'; // Default fallback title
      $archivePageUrl = get_post_type_archive_link('proje');

      $archivePageId = $this->templateCache->getPageIdByTemplate('app/templates/project/archive-projects.php');

      if ($archivePageId) {
        $archivePageUrl = get_permalink($archivePageId);
        $archivePageTitle = $this->getTranslatedTitle($archivePageId);
      }

      $breadcrumbs[] = ['title' => $archivePageTitle, 'url' => $archivePageUrl];
    }

    // --- Current Page Breadcrumb ---
    $breadcrumbs[] = ['title' => $displayTitle, 'url' => ''];

    $data = [
      'title' => $displayTitle,
      'backgroundImageUrl' => $banner_image_url,
      'breadcrumbs' => $breadcrumbs,
    ];

    return apply_filters('ecommerce_core_post_content_data_banner', $data);
  }

  /**
   * Gathers data for the 'post_header' layout.
   */
  public function getHeaderData(): array
  {
    $data = [
      'title' => $this->dataTranslator->getSubField('title'),
      'show_separator' => get_sub_field('show_separator'),
    ];
    return apply_filters('ecommerce_core_post_content_data_header', $data);
  }

  /**
   * Gathers data for the 'post_wysiwyg' layout.
   */
  public function getWysiwygData(): array
  {
    $data = [
      'content' => $this->dataTranslator->getSubField('content_editor'),
    ];
    return apply_filters('ecommerce_core_post_content_data_wysiwyg', $data);
  }

  /**
   * Gathers data for the 'post_single_image' layout.
   */
  public function getSingleImageData(): array
  {
    $data = [
      'image' => get_sub_field('image'),
    ];
    return apply_filters('ecommerce_core_post_content_data_single_image', $data);
  }

  /**
   * Gathers data for the 'post_checklist' layout.
   */
  public function getChecklistData(): array
  {
    $data = [
      'title' => $this->dataTranslator->getSubField('title'),
      'paragraph' => $this->dataTranslator->getSubField('paragraph'),
      'items' => get_sub_field('items') ?: [],
    ];
    return apply_filters('ecommerce_core_post_content_data_checklist', $data);
  }

  /**
   * Gathers data for the 'post_image_with_features' layout.
   */
  public function getImageWithFeaturesData(): array
  {
    $data = [
      'title' => $this->dataTranslator->getSubField('title'),
      'paragraph' => $this->dataTranslator->getSubField('paragraph'),
      'image' => get_sub_field('image'),
      'features' => [
        'feature_1' => [
          'title' => $this->dataTranslator->getSubField('feature_1_title'),
          'text'  => $this->dataTranslator->getSubField('feature_1_text'),
        ],
        'feature_2' => [
          'title' => $this->dataTranslator->getSubField('feature_2_title'),
          'text'  => $this->dataTranslator->getSubField('feature_2_text'),
        ],
        'feature_3' => [
          'title' => $this->dataTranslator->getSubField('feature_3_title'),
          'text'  => $this->dataTranslator->getSubField('feature_3_text'),
        ],
      ],
    ];
    return apply_filters('ecommerce_core_post_content_data_image_with_features', $data);
  }

  /**
   * Gathers data for the 'post_accordion' layout.
   */
  public function getAccordionData(): array
  {
    $data = [
      'items' => get_sub_field('items') ?: [],
    ];
    return apply_filters('ecommerce_core_post_content_data_accordion', $data);
  }

  /**
   * Gathers data for the 'post_video' layout.
   */
  public function getVideoData(): array
  {
    $data = [
      'embedHtml' => get_sub_field('video_url'),
      'posterImage' => get_sub_field('poster_image'),
    ];
    return apply_filters('ecommerce_core_post_content_data_video', $data);
  }

  /**
   * Gathers data for the 'post_gallery' layout.
   */
  public function getGalleryData(): array
  {
    $images = get_sub_field('gallery_images');
    $data = [
      'images' => is_array($images) ? $images : [],
    ];
    return apply_filters('ecommerce_core_post_content_data_gallery', $data);
  }
}
