<?php

namespace App\Features\PageContentACF\FlexibleContentLayouts;

use App\Features\PageContentACF\FlexibleContentLayouts\Layouts\PageBanner;
use App\Features\PageContentACF\FlexibleContentLayouts\Layouts\CtaImage;
use App\Features\PageContentACF\FlexibleContentLayouts\Layouts\CtaSlider;
use App\Features\PageContentACF\FlexibleContentLayouts\Layouts\HeroSlider;
use App\Features\PageContentACF\FlexibleContentLayouts\Layouts\HeroBento;
use App\Features\PageContentACF\FlexibleContentLayouts\Layouts\OurBlog;
use App\Features\PageContentACF\FlexibleContentLayouts\Layouts\OurServices;
use App\Features\PageContentACF\FlexibleContentLayouts\Layouts\OurProjects;
use App\Features\PageContentACF\FlexibleContentLayouts\Layouts\Wysiwyg;
use App\Features\PageContentACF\FlexibleContentLayouts\Layouts\Marquee;
use App\Features\PageContentACF\FlexibleContentLayouts\Layouts\ImgWContent;
use App\Features\PageContentACF\FlexibleContentLayouts\Layouts\CategoriesSlider;
use App\Features\PageContentACF\FlexibleContentLayouts\Layouts\FeaturedProductsSlider;
use App\Features\PageContentACF\FlexibleContentLayouts\Layouts\TwinContent;
use App\Features\PageContentACF\FlexibleContentLayouts\Layouts\ArticleWMedia;
use App\Features\PageContentACF\FlexibleContentLayouts\Layouts\ArticleWSlider;
use App\Features\PageContentACF\FlexibleContentLayouts\Layouts\FullWidthImage;
use App\Features\PageContentACF\FlexibleContentLayouts\Layouts\CatalogueForm;
use App\Features\PageContentACF\FlexibleContentLayouts\Layouts\RecentlyViewed;
use App\Features\PageContentACF\FlexibleContentLayouts\Layouts\FeatureList;
use App\Shared\Logger\LoggerInterface;

if (!defined('ABSPATH')) {
  exit;
}

/**
 * Manages the registration of ACF Flexible Content field groups for page content.
 * This class acts as the central orchestrator, using a map to assign specific
 * layouts to different page templates.
 */
class PageContentLayoutManager
{
  private FlexibleContentLayoutsRegistry $registry;
  private AcfFieldGroupRegistrar $fieldGroupRegistrar;
  private LoggerInterface $logger;

  /**
   * Defines which layouts are available for which page templates.
   * Each template now has a complete, explicit list of its available layouts.
   */
  private array $layoutMap = [
    'templates' => [
      'app/templates/home.php' => [
        'page_banner',
        'hero_slider',
        'hero_bento',
        'our_services',
        'our_projects',
        'our_blog',
        'cta_image',
        'cta_slider',
        'wysiwyg',
        'marquee',
        'img_w_content',
        'categories_slider',
        'featured_products_slider',
        'twin_content',
        'article_w_media',
        'article_w_slider',
        'full_width_image',
        'catalogue_form',
        'recently_viewed',
        'feature_list',
      ],
      'app/templates/about.php' => [
        'hero_slider',
        'hero_bento',
        'page_banner',
        'our_services',
        'our_projects',
        'our_blog',
        'cta_image',
        'cta_slider',
        'wysiwyg',
        'marquee',
        'img_w_content',
        'categories_slider',
        'featured_products_slider',
        'twin_content',
        'article_w_media',
        'article_w_slider',
        'full_width_image',
        'catalogue_form',
        'recently_viewed',
        'feature_list',
      ],
      'app/templates/contact.php' => [
        'page_banner',
      ],
      'app/templates/franchise.php' => [
        'page_banner',
      ],
      'app/templates/legal/seller-info.php' => [
        'page_banner',
      ],
      'app/templates/legal/return-policy.php' => [
        'page_banner',
      ],
      'app/templates/legal/cookie-policy.php' => [
        'page_banner',
      ],
      'app/templates/legal/privacy-policy.php' => [
        'page_banner',
      ],
      'app/templates/legal/kvkk-clarification.php' => [
        'page_banner',
      ],
      'app/templates/service/archive-services.php' => [
        'page_banner',
      ],
      'app/templates/project/archive-projects.php' => [
        'page_banner',
      ],
      'app/templates/ecommerce/order/order.php' => [
        'page_banner',
        'cta_slider',
      ],
      'app/templates/ecommerce/wishlist/wishlist.php' => [
        'page_banner',
        'cta_slider',
        'recently_viewed',
      ],
      'app/templates/ecommerce/compare/compare.php' => [
        'page_banner',
        'cta_slider',
        'recently_viewed',
      ],
      // Special Keys for Pages managed by WordPress or WooCommerce Settings
      'posts_page' => [
        'page_banner',
      ],
      'shop_page' => [
        'page_banner',
        'cta_slider',
        'recently_viewed',
      ],
      'cart_page' => [
        'page_banner',
        'cta_slider',
        'recently_viewed',
      ],
      'checkout_page' => [
        'page_banner',
        'cta_slider',
      ],
    ],
  ];

  public function __construct(
    FlexibleContentLayoutsRegistry $registry,
    AcfFieldGroupRegistrar $fieldGroupRegistrar,
    LoggerInterface $logger
  ) {
    $this->registry = $registry;
    $this->fieldGroupRegistrar = $fieldGroupRegistrar;
    $this->logger = $logger;

    // FIX: Run this after the theme has loaded (priority 20), 
    // but before ACF initializes (which happens on the 'init' hook).
    add_action('after_setup_theme', [$this, 'initializeLayouts'], 99);
  }

  /**
   * Called during the 'init' hook.
   */
  public function initializeLayouts(): void
  {
    $this->registerAllLayouts();
    $this->registerFlexibleContentGroups();
  }

  /**
   * Registers all individual layout classes with the registry.
   */
  private function registerAllLayouts(): void
  {
    $layoutsToRegister = [
      'our_services' => OurServices::class,
      'our_projects' => OurProjects::class,
      'our_blog' => OurBlog::class,
      'hero_slider' => HeroSlider::class,
      'hero_bento' => HeroBento::class,
      'page_banner' => PageBanner::class,
      'cta_image' => CtaImage::class,
      'wysiwyg' => Wysiwyg::class,
      'cta_slider' => CtaSlider::class,
      'marquee' => Marquee::class,
      'img_w_content' => ImgWContent::class,
      'categories_slider' => CategoriesSlider::class,
      'featured_products_slider' => FeaturedProductsSlider::class,
      'twin_content' => TwinContent::class,
      'article_w_media' => ArticleWMedia::class,
      'article_w_slider' => ArticleWSlider::class,
      'full_width_image' => FullWidthImage::class,
      'catalogue_form' => CatalogueForm::class,
      'recently_viewed' => RecentlyViewed::class,
      'feature_list' => FeatureList::class,
    ];

    // Allow client themes to register their own layout classes or remove existing ones
    $layoutsToRegister = apply_filters('ecommerce_core_page_content_layout_classes', $layoutsToRegister);

    foreach ($layoutsToRegister as $key => $class) {
      $this->registry->register($key, $class);
    }
  }

  /**
   * Gathers layout definitions based on the map and instructs the Registrar
   * to register a separate flexible content field group for each template.
   */
  private function registerFlexibleContentGroups(): void
  {
    // Allow client themes to modify the template-to-layout map
    $templatesMap = apply_filters('ecommerce_core_page_content_layout_map', $this->layoutMap['templates']);

    foreach ($templatesMap as $template => $layoutKeys) {
      $layouts = $this->registry->getLayoutFieldsByKeys($layoutKeys);

      if (empty($layouts)) {
        // Log warning if a defined template map resulted in zero valid layouts.
        // This usually means the keys in layoutMap don't match keys in registerAllLayouts.
        $this->logger->warning('PageContentLayoutManager: No valid layouts found for template.', [
          'template' => $template,
          'keys_requested' => $layoutKeys
        ]);
        continue;
      }

      // Generate a unique key and a user-friendly title for the group
      $sanitizedTemplateName = str_replace(['/', '.', '-'], '_', $template);
      $groupKey = 'group_page_content_' . $sanitizedTemplateName;
      $groupTitle = 'Page Content (' . ucfirst(str_replace('_', ' ', basename($template, '.php'))) . ')';

      // Build the location rules for ACF
      $locationRule = [];
      if ($template === 'posts_page') {
        $locationRule = [['param' => 'page_type', 'operator' => '==', 'value' => 'posts_page']];
      } elseif (in_array($template, ['shop_page', 'cart_page', 'checkout_page'])) {
        if (function_exists('wc_get_page_id')) {
          // 'shop_page' -> 'shop', 'cart_page' -> 'cart'
          $page_key = str_replace('_page', '', $template);
          $page_id = wc_get_page_id($page_key);
          if ($page_id) {
            $locationRule = [['param' => 'page', 'operator' => '==', 'value' => $page_id]];
          } else {
            // Log if we expect a Woo page ID but can't find it (e.g. WC not fully setup)
            $this->logger->notice('PageContentLayoutManager: Could not find WooCommerce page ID.', ['key' => $page_key]);
          }
        }
      } else {
        $locationRule = [['param' => 'page_template', 'operator' => '==', 'value' => $template]];
      }

      if (!empty($locationRule)) {
        $this->fieldGroupRegistrar->register(
          $groupKey,
          $groupTitle,
          $layouts,
          [$locationRule],
          'page_content_sections' // Field name for page content
        );
      }
    }
  }
}
