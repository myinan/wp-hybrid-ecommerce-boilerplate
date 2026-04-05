<?php

/**
 * The template for displaying the cart page.
 *
 * This template is a simple wrapper that provides a root element for the
 * React 'CartPage' component to hydrate into.
 */

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

// Get services from the global DI container.
global $container;
$view = $container->get('view');
$pagePartialsDataProvider = $container->get('page_partials_data_provider');

// Render the theme header.
$view->renderHeader();

// Get the ID of the page designated as the Cart page
$cart_page_id = wc_get_page_id('cart');
if ($cart_page_id && have_rows('page_content_sections', $cart_page_id)) {
  while (have_rows('page_content_sections', $cart_page_id)) {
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

<!-- Root container for the React Cart Page component to hydrate -->
<div
  id="cart-page-root"
  class="cart-page"
  data-hydrate-component="CartPage"
  style="min-height: 60vh;">
  <!-- React will render the full cart page content here -->
</div>

<?php
// Render the theme footer.
$view->renderFooter();
?>