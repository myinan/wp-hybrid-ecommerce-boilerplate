<?php

namespace App\Partials\PageContent;

use App\Shared\Lang\StaticTranslator\StaticTranslatorInterface;
use App\Shared\Lang\DataTranslator;
use App\Shared\Cache\Utils\TemplateCacheService;
use WP_Query;

/**
 * Provides prepared data arrays for page-level partials.
 * Centralizes ACF data fetching and adds dynamic translation logic for internal links
 * by mapping URLs back to specific page IDs and templates.
 */
class PagePartialsDataProvider
{
  private StaticTranslatorInterface $translator;
  private DataTranslator $dataTranslator;
  private TemplateCacheService $templateCache;

  public function __construct(
    StaticTranslatorInterface $translator,
    DataTranslator $dataTranslator,
    TemplateCacheService $templateCache
  ) {
    $this->translator = $translator;
    $this->dataTranslator = $dataTranslator;
    $this->templateCache = $templateCache;
  }

  // --- START: PRIVATE HELPER METHODS ---

  /**
   * Resolves a Page ID from a given URL by checking standard WordPress settings
   * and custom theme templates.
   */
  private function getIdFromUrl(string $url): int
  {
    $url = untrailingslashit($url);

    // 1. Check Homepage
    if ($url === untrailingslashit(home_url())) {
      return (int) get_option('page_on_front');
    }

    // 2. Check Shop Page
    if (class_exists('WooCommerce')) {
      $shopId = (int) wc_get_page_id('shop');
      if ($shopId > 0 && $url === untrailingslashit(get_permalink($shopId))) {
        return $shopId;
      }
    }

    // 3. Check Blog Posts Page
    $blogId = (int) get_option('page_for_posts');
    if ($blogId > 0 && $url === untrailingslashit(get_permalink($blogId))) {
      return $blogId;
    }

    // 4. Check Services Archive Template
    $servicesId = $this->templateCache->getPageIdByTemplate('app/templates/service/archive-services.php');
    if ($servicesId > 0 && $url === untrailingslashit(get_permalink($servicesId))) {
      return $servicesId;
    }

    // 5. Check Projects Archive Template
    $projectsId = $this->templateCache->getPageIdByTemplate('app/templates/project/archive-projects.php');
    if ($projectsId > 0 && $url === untrailingslashit(get_permalink($projectsId))) {
      return $projectsId;
    }

    // 6. Fallback to standard resolver for generic pages/posts
    return url_to_postid($url);
  }

  /**
   * Resolves a dynamic title for an ACF Link field.
   */
  private function resolveLinkTitle($link): ?array
  {
    if (!is_array($link) || empty($link['url'])) {
      return null;
    }

    $postId = $this->getIdFromUrl($link['url']);

    if ($postId > 0) {
      $translatedTitle = $this->getTranslatedTitle($postId);
      if (!empty($translatedTitle)) {
        $link['title'] = $translatedTitle;
      }
    }

    return $link;
  }

  private function getTranslatedTitle($post): string
  {
    $post_id = is_object($post) ? $post->ID : $post;
    $translated_title = $this->dataTranslator->getField('page_title', $post_id);
    return !empty($translated_title) ? $translated_title : get_the_title($post_id);
  }

  private function getTranslatedExcerpt($post): string
  {
    $post_id = is_object($post) ? $post->ID : $post;
    $translated_excerpt = $this->dataTranslator->getField('post_excerpt', $post_id);
    return !empty($translated_excerpt) ? $translated_excerpt : get_the_excerpt($post_id);
  }

  private function getFirstVideoFromPost(int $post_id): ?array
  {
    if (!function_exists('have_rows')) return null;
    if (have_rows('post_content_sections', $post_id)) {
      while (have_rows('post_content_sections', $post_id)) {
        the_row();
        if (get_row_layout() === 'post_video') {
          return [
            'embed_html' => get_sub_field('video_url'),
            'poster_image' => get_sub_field('poster_image'),
          ];
        }
      }
    }
    return null;
  }

  /**
   * Generic method for client themes to fetch data for their custom layouts.
   * This simply acts as a hook point for the theme to inject its own logic.
   *
   * @param string $layoutName The ACF layout name (e.g. 'client_custom_section')
   * @return array
   */
  public function getCustomLayoutData(string $layoutName): array
  {
    return apply_filters('ecommerce_core_page_content_custom_data', [], $layoutName, $this);
  }

  // --- END: PRIVATE HELPER METHODS ---

  public function getPageBannerData(): array
  {
    $context_id = 0;
    $displayTitle = '';

    if (is_shop()) {
      $context_id = wc_get_page_id('shop');
    } elseif (is_post_type_archive('hizmet') || is_page_template('app/templates/service/archive-services.php')) {
      $context_id = $this->templateCache->getPageIdByTemplate('app/templates/service/archive-services.php');
    } elseif (is_post_type_archive('proje') || is_page_template('app/templates/project/archive-projects.php')) {
      $context_id = $this->templateCache->getPageIdByTemplate('app/templates/project/archive-projects.php');
    } elseif (is_home()) {
      $context_id = get_option('page_for_posts');
    } elseif (is_singular()) {
      $context_id = get_the_ID();
    }

    $displayTitle = !empty($displayTitle) ? $displayTitle : $this->getTranslatedTitle($context_id);

    $breadcrumbs = [];
    $homePageId = get_option('page_on_front');
    if ($homePageId) {
      $breadcrumbs[] = ['title' => $this->getTranslatedTitle($homePageId), 'url' => home_url('/')];
    }
    $breadcrumbs[] = ['title' => $displayTitle, 'url' => ''];

    $data = [
      'title'                   => $displayTitle,
      'breadcrumbs'             => $breadcrumbs,
      'background_image'        => get_sub_field('background_image'),
      'background_image_mobile' => get_sub_field('background_image_mobile'),
    ];

    return apply_filters('ecommerce_core_page_content_data_page_banner', $data);
  }

  public function getPostTypeArchiveData(array $args = []): array
  {
    global $wp_query;
    $post_type = $args['post_type'] ?? 'post';
    $posts_per_page = $args['posts_per_page'] ?? 6;
    $translation_prefix = ['hizmet' => 'archiveList.service', 'proje' => 'archiveList.project', 'post' => 'archiveList.post'][$post_type] ?? 'archiveList.post';

    $data = ['title' => $this->translator->get($translation_prefix . '.title'), 'posts' => [], 'pagination_html' => ''];
    $is_true_archive = is_post_type_archive($post_type) || ($post_type === 'post' && is_home());
    $query = $is_true_archive ? $wp_query : new \WP_Query(['post_type' => $post_type, 'posts_per_page' => $posts_per_page]);

    if ($query->have_posts()) {
      while ($query->have_posts()) {
        $query->the_post();
        $post_id = get_the_ID();
        $videoData = $this->getFirstVideoFromPost($post_id);
        $data['posts'][] = [
          'permalink' => get_permalink(),
          'thumbnail_url' => get_the_post_thumbnail_url($post_id, 'large'),
          'video_embed' => $videoData ? $videoData['embed_html'] : null,
          'title' => $this->getTranslatedTitle($post_id),
          'excerpt' => $this->getTranslatedExcerpt($post_id),
          'button_text' => $this->translator->get($translation_prefix . '.buttonText'),
        ];
      }
    }
    wp_reset_postdata();
    return apply_filters('ecommerce_core_page_content_data_archive', $data, $post_type);
  }

  public function getOurServicesData(): array
  {
    $items = get_sub_field('service_items') ?: [];
    $processedItems = [];
    foreach ($items as $item) {
      $service_post = $item['service_post'] ?? null;
      if (!$service_post instanceof \WP_Post) continue;
      $processedItems[] = [
        'title' => $this->getTranslatedTitle($service_post),
        'description' => $this->getTranslatedExcerpt($service_post),
        'image' => ['url' => get_the_post_thumbnail_url($service_post->ID, 'large')],
        'link' => ['url' => get_permalink($service_post), 'title' => $this->translator->get('archiveList.service.buttonText')],
        'icon_name' => $item['icon_name'] ?? 'massages',
      ];
    }
    $data = [
      'sub_title' => $this->dataTranslator->getSubField('sub_title'),
      'title' => $this->dataTranslator->getSubField('title'),
      'button_link' => $this->resolveLinkTitle(get_sub_field('button_link')),
      'service_items' => $processedItems
    ];
    return apply_filters('ecommerce_core_page_content_data_our_services', $data);
  }

  public function getOurProjectsData(): array
  {
    $items = get_sub_field('project_items') ?: [];
    $processedItems = [];
    foreach ($items as $item) {
      $project_post = $item['project_post'] ?? null;
      if (!$project_post instanceof \WP_Post) continue;
      $processedItems[] = [
        'title' => $this->getTranslatedTitle($project_post),
        'excerpt' => $this->getTranslatedExcerpt($project_post),
        'thumbnail_url' => get_the_post_thumbnail_url($project_post, 'large'),
        'permalink' => get_permalink($project_post),
        'read_more_text' => $this->translator->get('archiveList.project.buttonText'),
      ];
    }
    $data = [
      'sub_title' => $this->dataTranslator->getSubField('sub_title'),
      'title' => $this->dataTranslator->getSubField('title'),
      'button' => $this->resolveLinkTitle(get_sub_field('button')),
      'projects' => $processedItems
    ];
    return apply_filters('ecommerce_core_page_content_data_our_projects', $data);
  }

  public function getOurBlogData(): array
  {
    $posts_data = [];
    $recent_posts_query = new \WP_Query(['post_type' => 'post', 'posts_per_page' => (int) (get_sub_field('post_count') ?: 3)]);
    while ($recent_posts_query->have_posts()) {
      $recent_posts_query->the_post();
      $post_id = get_the_ID();
      $posts_data[] = [
        'permalink' => get_permalink(),
        'thumbnail_url' => get_the_post_thumbnail_url($post_id, 'large'),
        'title' => $this->getTranslatedTitle($post_id),
        'excerpt' => $this->getTranslatedExcerpt($post_id),
      ];
    }
    wp_reset_postdata();
    $data = [
      'sub_title' => $this->dataTranslator->getSubField('sub_title'),
      'title' => $this->dataTranslator->getSubField('title'),
      'button' => $this->resolveLinkTitle(get_sub_field('button')),
      'posts' => $posts_data
    ];
    return apply_filters('ecommerce_core_page_content_data_our_blog', $data);
  }

  public function getHeroSliderData(): array
  {
    $slidesRaw = get_sub_field('slides') ?: [];
    $processedSlides = [];
    foreach ($slidesRaw as $slide) {
      $processedSlides[] = [
        'image_desktop' => $slide['image_desktop'] ?? null,
        'image_mobile'  => $slide['image_mobile'] ?? null,
        'sub_title'     => $this->dataTranslator->getValue($slide, 'sub_title'),
        'title'         => $this->dataTranslator->getValue($slide, 'title'),
        'button_text'   => $this->dataTranslator->getValue($slide, 'button_text'),
        'link'          => $this->resolveLinkTitle($slide['link'] ?? null),
      ];
    }
    $data = ['slides' => $processedSlides];
    return apply_filters('ecommerce_core_page_content_data_hero_slider', $data);
  }

  public function getHeroBentoData(): array
  {
    $processBanner = function ($fieldName) {
      $group = get_sub_field($fieldName);
      if (!$group || !is_array($group)) return null;

      return [
        'image'      => $group['image'] ?? null,
        'sub_title'  => $this->dataTranslator->getValue($group, 'sub_title'),
        'title'      => $this->dataTranslator->getValue($group, 'title'),
        'price_text' => $this->dataTranslator->getValue($group, 'price_text'),
        'link'       => $this->resolveLinkTitle($group['link'] ?? null),
        'text_color' => $group['text_color'] ?? 'light',
      ];
    };

    $slidesRaw = get_sub_field('slides') ?: [];
    $processedSlides = [];
    foreach ($slidesRaw as $slide) {
      $processedSlides[] = [
        'image'       => $slide['image'] ?? null,
        'sub_title'   => $this->dataTranslator->getValue($slide, 'sub_title'),
        'title'       => $this->dataTranslator->getValue($slide, 'title'),
        'description' => $this->dataTranslator->getValue($slide, 'description'),
        'button'      => $this->resolveLinkTitle($slide['button'] ?? null),
      ];
    }

    $data = [
      'slides'              => $processedSlides,
      'banner_middle'       => $processBanner('hb_middle'),
      'banner_top_right'    => $processBanner('hb_top_right'),
      'banner_bottom_right' => $processBanner('hb_bottom_right'),
    ];
    return apply_filters('ecommerce_core_page_content_data_hero_bento', $data);
  }

  public function getCtaSliderData(): array
  {
    $slidesRaw = get_sub_field('slides') ?: [];
    $processedSlides = [];
    foreach ($slidesRaw as $slide) {
      $processedSlides[] = [
        'image_desktop' => $slide['image_desktop'] ?? null,
        'image_mobile'  => $slide['image_mobile'] ?? null,
        'sub_title'     => $this->dataTranslator->getValue($slide, 'sub_title'),
        'title'         => $this->dataTranslator->getValue($slide, 'title'),
      ];
    }
    $data = ['slides' => $processedSlides];
    return apply_filters('ecommerce_core_page_content_data_cta_slider', $data);
  }

  public function getCtaImageData(): array
  {
    $data = [
      'background_image_desktop' => get_sub_field('background_image_desktop'),
      'background_image_mobile'  => get_sub_field('background_image_mobile'),
      'title'  => $this->dataTranslator->getSubField('title'),
      'button' => $this->resolveLinkTitle(get_sub_field('button'))
    ];
    return apply_filters('ecommerce_core_page_content_data_cta_image', $data);
  }

  public function getWysiwygData(): array
  {
    $data = ['content' => $this->dataTranslator->getSubField('content_editor')];
    return apply_filters('ecommerce_core_page_content_data_wysiwyg', $data);
  }

  public function getMarqueeData(): array
  {
    $itemsRaw = get_sub_field('marquee_items') ?: [];
    $processedItems = [];
    foreach ($itemsRaw as $item) {
      $processedItems[] = ['text' => $this->dataTranslator->getValue($item, 'text')];
    }
    $data = [
      'background_color' => get_sub_field('background_color') ?: '#ffffff',
      'text_color'       => get_sub_field('text_color') ?: '#000000',
      'items'            => $processedItems,
    ];
    return apply_filters('ecommerce_core_page_content_data_marquee', $data);
  }

  public function getImgWContentData(): array
  {
    $data = [
      'image_position' => get_sub_field('image_position') ?: 'left',
      'image'     => get_sub_field('image'),
      'sub_title' => $this->dataTranslator->getSubField('sub_title'),
      'title'     => $this->dataTranslator->getSubField('title'),
      'content'   => $this->dataTranslator->getSubField('content'),
      'button'    => $this->resolveLinkTitle(get_sub_field('button')),
    ];
    return apply_filters('ecommerce_core_page_content_data_img_w_content', $data);
  }

  public function getCategoriesSliderData(): array
  {
    $categoriesRaw = get_sub_field('categories') ?: [];
    $processedItems = [];
    foreach ($categoriesRaw as $row) {
      $termId = $row['category_term'];
      $term = get_term($termId, 'product_cat');
      if (!$term || is_wp_error($term)) continue;
      $thumbnailId = get_term_meta($termId, 'thumbnail_id', true);
      $processedItems[] = [
        'id'    => $termId,
        'name'  => $this->dataTranslator->getField('name', 'product_cat_' . $termId) ?: $term->name,
        'link'  => get_term_link($term),
        'image' => $thumbnailId ? wp_get_attachment_image_url($thumbnailId, 'medium') : wc_placeholder_img_src(),
      ];
    }
    $data = ['items' => $processedItems];
    return apply_filters('ecommerce_core_page_content_data_categories_slider', $data);
  }

  public function getFeaturedProductsSliderData(): array
  {
    $data = [
      'title' => $this->dataTranslator->getSubField('title'),
      'sub_title' => $this->dataTranslator->getSubField('sub_title'),
    ];
    return apply_filters('ecommerce_core_page_content_data_featured_products_slider', $data);
  }

  public function getTwinContentData(): array
  {
    $left = get_sub_field('left_content');
    $right = get_sub_field('right_content');
    $data = [
      'left'  => [
        'image' => $left['image'] ?? null,
        'link'  => $this->resolveLinkTitle($left['link'] ?? null)
      ],
      'right' => [
        'image' => $right['image'] ?? null,
        'link'  => $this->resolveLinkTitle($right['link'] ?? null)
      ],
    ];
    return apply_filters('ecommerce_core_page_content_data_twin_content', $data);
  }

  public function getArticleWMediaData(): array
  {
    $data = [
      'media_position' => get_sub_field('media_position') ?: 'left',
      'media_type'     => get_sub_field('media_type') ?: 'image',
      'image'          => get_sub_field('image'),
      'video_file'     => get_sub_field('video_file'),
      'sub_title'      => $this->dataTranslator->getSubField('sub_title'),
      'title'          => $this->dataTranslator->getSubField('title'),
      'content'        => $this->dataTranslator->getSubField('content'),
    ];
    return apply_filters('ecommerce_core_page_content_data_article_w_media', $data);
  }

  public function getArticleWSliderData(): array
  {
    $slidesRaw = get_sub_field('slides') ?: [];
    $processedSlides = [];
    foreach ($slidesRaw as $slide) {
      if (!empty($slide['image'])) $processedSlides[] = $slide['image'];
    }
    $data = [
      'media_position' => get_sub_field('media_position') ?: 'left',
      'slides'         => $processedSlides,
      'sub_title'      => $this->dataTranslator->getSubField('sub_title'),
      'title'          => $this->dataTranslator->getSubField('title'),
      'content'        => $this->dataTranslator->getSubField('content'),
    ];
    return apply_filters('ecommerce_core_page_content_data_article_w_slider', $data);
  }

  public function getFullWidthImageData(): array
  {
    $data = [
      'image_desktop' => get_sub_field('image_desktop'),
      'image_mobile'  => get_sub_field('image_mobile'),
      'button'        => $this->resolveLinkTitle(get_sub_field('button')),
    ];
    return apply_filters('ecommerce_core_page_content_data_full_width_image', $data);
  }

  public function getCatalogueFormData(): array
  {
    $data = ['image' => get_sub_field('image')];
    return apply_filters('ecommerce_core_page_content_data_catalogue_form', $data);
  }

  public function getRecentlyViewedData(): array
  {
    $data = [
      'title' => $this->dataTranslator->getSubField('title'),
      'sub_title' => $this->dataTranslator->getSubField('sub_title'),
    ];
    return apply_filters('ecommerce_core_page_content_data_recently_viewed', $data);
  }

  public function getFeatureListData(): array
  {
    $rows = get_sub_field('features') ?: [];
    $processedItems = [];
    foreach ($rows as $row) {
      $processedItems[] = [
        'icon'      => $row['icon_name'] ?? 'truck',
        'title'     => $this->dataTranslator->getValue($row, 'title'),
        'sub_title' => $this->dataTranslator->getValue($row, 'sub_title'),
      ];
    }
    $data = ['items' => $processedItems];
    return apply_filters('ecommerce_core_page_content_data_feature_list', $data);
  }
}
