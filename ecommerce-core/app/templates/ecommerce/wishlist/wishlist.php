<?php

/**
 * Template Name: Wishlist Page
 *
 * The template for displaying the wishlist page.
 */

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

// Get services from the global DI container.
global $container;
$view = $container->get('view');
$pagePartialsDataProvider = $container->get('page_partials_data_provider');
$templateCacheService = $container->get('template_cache_service');

// Render the theme header.
$view->renderHeader();

// Get the ID of the page designated as the Wishlist page via template
$wishlist_page_id = $templateCacheService->getPageIdByTemplate('app/templates/ecommerce/wishlist/wishlist.php');

if ($wishlist_page_id && have_rows('page_content_sections', $wishlist_page_id)) {
  while (have_rows('page_content_sections', $wishlist_page_id)) {
    the_row();
    $layout = get_row_layout();

    switch ($layout) {
      case 'page_banner_section':
        $bannerData = $pagePartialsDataProvider->getPageBannerData();
        $view->render('app/Partials/PageContent/views/page-banner', null, ['data' => $bannerData]);
        break;

      case 'cta_slider_section':
        $data = $pagePartialsDataProvider->getCtaSliderData();
        if (!empty($data['slides'])) {
          $view->render('app/Partials/PageContent/views/cta-slider', null, ['data' => $data]);
        }
        break;

      case 'recently_viewed_section':
        $data = $pagePartialsDataProvider->getRecentlyViewedData();
        if (!empty($data['title'])) {
          $view->render('app/Partials/PageContent/views/recently-viewed', null, ['data' => $data]);
        }
        break;
    }
  }
}
?>

<!-- Root container for the React Wishlist Page component to hydrate -->
<div
  id="wishlist-page-root"
  class="wishlist-page-container"
  data-hydrate-component="WishlistPage"
  style="min-height: 60vh;">
  <!-- React will render the full wishlist page content here -->
</div>

<?php
// Render the theme footer.
$view->renderFooter();
?>