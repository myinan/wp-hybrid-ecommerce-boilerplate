<?php

/**
 * Template Name: Home
 */

global $container;
$cache = $container->get('theme_cache');
$languageManager = $container->get('language_manager');
$view = $container->get('view');
$pagePartialsDataProvider = $container->get('page_partials_data_provider');

// 1. Determine Cache Key Context
$currentLang = $languageManager->getCurrentLanguageCode();

// 2. Check Cache Bypass Conditions
// (Logged in users and Debug mode should always see fresh content)
$bypassCache = is_user_logged_in() || (defined('WP_DEBUG') && WP_DEBUG === true);

// 3. Try to Get Cached HTML
// We use the 'home_page' group defined in cache-rules.php
if (!$bypassCache) {
  $cachedContent = $cache->get($currentLang, 'home_page');
  if ($cachedContent !== false) {
    echo $cachedContent;
    return;
  }
}

// 4. Start Buffering
ob_start();

// --- RENDER CONTENT ---

// Render the theme header.
$view->renderHeader();

if (have_rows('page_content_sections')) {
  while (have_rows('page_content_sections')) {
    the_row();
    $layout = get_row_layout();

    // A single, unified switch statement for all layouts.
    switch ($layout) {
      case 'page_banner_section':
        $data = $pagePartialsDataProvider->getPageBannerData();
        if (!empty($data['title'])) {
          $view->render('app/Partials/PageContent/views/page-banner', null, ['data' => $data]);
        }
        break;

      case 'hero_slider_section':
        $data = $pagePartialsDataProvider->getHeroSliderData();
        if (!empty($data['slides'])) {
          $view->render('app/Partials/PageContent/views/hero-slider', null, ['data' => $data]);
        }
        break;

      case 'hero_bento_section':
        $data = $pagePartialsDataProvider->getHeroBentoData();
        $view->render('app/Partials/PageContent/views/hero-bento', null, ['data' => $data]);
        break;

      case 'cta_image_section':
        $data = $pagePartialsDataProvider->getCtaImageData();
        if (!empty($data['title'])) {
          $view->render('app/Partials/PageContent/views/cta-image', null, ['data' => $data]);
        }
        break;

      case 'cta_slider_section':
        $data = $pagePartialsDataProvider->getCtaSliderData();
        if (!empty($data['slides'])) {
          $view->render('app/Partials/PageContent/views/cta-slider', null, ['data' => $data]);
        }
        break;

      case 'our_services_section':
        $data = $pagePartialsDataProvider->getOurServicesData();
        if (!empty($data['service_items'])) {
          $view->render('app/Partials/PageContent/views/our-services', null, ['data' => $data]);
        }
        break;

      case 'our_projects_section':
        $data = $pagePartialsDataProvider->getOurProjectsData();
        if (!empty($data['projects'])) {
          $view->render('app/Partials/PageContent/views/our-projects', null, ['data' => $data]);
        }
        break;

      case 'our_blog_section':
        $data = $pagePartialsDataProvider->getOurBlogData();
        if (!empty($data['posts'])) {
          $view->render('app/Partials/PageContent/views/our-blog', null, ['data' => $data]);
        }
        break;

      case 'wysiwyg_section':
        $data = $pagePartialsDataProvider->getWysiwygData();
        if (!empty(array_filter($data))) {
          $view->render('app/Partials/PageContent/views/wysiwyg', null, ['data' => $data]);
        }
        break;

      case 'marquee_section':
        $data = $pagePartialsDataProvider->getMarqueeData();
        if (!empty(array_filter($data))) {
          $view->render('app/Partials/PageContent/views/marquee', null, ['data' => $data]);
        }
        break;

      case 'img_w_content_section':
        $data = $pagePartialsDataProvider->getImgWContentData();
        if (!empty(array_filter($data))) {
          $view->render('app/Partials/PageContent/views/img-w-content', null, ['data' => $data]);
        }
        break;

      case 'categories_slider_section':
        $data = $pagePartialsDataProvider->getCategoriesSliderData();
        if (!empty(array_filter($data))) {
          $view->render('app/Partials/PageContent/views/categories-slider', null, ['data' => $data]);
        }
        break;

      case 'featured_products_slider_section':
        $data = $pagePartialsDataProvider->getFeaturedProductsSliderData();
        if (!empty(array_filter($data))) {
          $view->render('app/Partials/PageContent/views/featured-products-slider', null, ['data' => $data]);
        }
        break;

      case 'twin_content_section':
        $data = $pagePartialsDataProvider->getTwinContentData();
        if (!empty(array_filter($data))) {
          $view->render('app/Partials/PageContent/views/twin-content', null, ['data' => $data]);
        }
        break;

      case 'article_w_media_section':
        $data = $pagePartialsDataProvider->getArticleWMediaData();
        if (!empty($data['title'])) {
          $view->render('app/Partials/PageContent/views/article-w-media', null, ['data' => $data]);
        }
        break;

      case 'article_w_slider_section':
        $data = $pagePartialsDataProvider->getArticleWSliderData();
        if (!empty($data['title'])) {
          $view->render('app/Partials/PageContent/views/article-w-slider', null, ['data' => $data]);
        }
        break;

      case 'full_width_image_section':
        $data = $pagePartialsDataProvider->getFullWidthImageData();
        // Render only if desktop image exists
        if (!empty($data['image_desktop'])) {
          $view->render('app/Partials/PageContent/views/full-w-img', null, ['data' => $data]);
        }
        break;

      case 'catalogue_form_section':
        $data = $pagePartialsDataProvider->getCatalogueFormData();
        $view->render('app/Partials/PageContent/views/catalogue-form', null, ['data' => $data]);
        break;

      case 'recently_viewed_section':
        $data = $pagePartialsDataProvider->getRecentlyViewedData();
        if (!empty($data['title'])) {
          $view->render('app/Partials/PageContent/views/recently-viewed', null, ['data' => $data]);
        }
        break;

      case 'feature_list_section':
        $data = $pagePartialsDataProvider->getFeatureListData();
        if (!empty($data['items'])) {
          $view->render('app/Partials/PageContent/views/feature-list', null, ['data' => $data]);
        }
        break;

      default:
        // Allow client themes to handle custom layouts
        // 1. Fetch data for custom layout via generic method
        $customData = $pagePartialsDataProvider->getCustomLayoutData($layout);

        // 2. Allow theme to render the layout
        do_action('ecommerce_core_render_custom_layout', $layout, $customData, $view);
        break;
    }
  }
} else {
?>
  <div class="content-block" id="content-area">
    <h1 style="text-align: center; padding: 5rem 1rem; min-height: 50vh; display: flex; align-items: center; justify-content: center;">
      <?php echo esc_html($view->t('comingSoon.title')); ?>
    </h1>
  </div>
<?php
}

// Render the theme footer.
$view->renderFooter();

// --- END RENDER CONTENT ---

$pageOutput = ob_get_contents();
ob_end_clean();

// 5. Save to Cache (if not bypassed)
if (!$bypassCache) {
  // Set cache for 3 hours
  $cache->set($currentLang, $pageOutput, 3 * HOUR_IN_SECONDS, 'home_page');
}

echo $pageOutput;
