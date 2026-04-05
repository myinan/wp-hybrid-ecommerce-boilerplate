<?php

/**
 * The template for displaying the Order Received (Thank You) page.
 * Loaded automatically via ThemeSetup.php when is_order_received_page() is true.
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

// Get the ID of the page designated as the Order Received page via template
$order_page_id = $templateCacheService->getPageIdByTemplate('app/templates/ecommerce/order/order.php');

if ($order_page_id && have_rows('page_content_sections', $order_page_id)) {
  while (have_rows('page_content_sections', $order_page_id)) {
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
    }
  }
}
?>

<!-- Root container for the React Order Page component to hydrate -->
<div
  id="order-page-root"
  class="order-page-container"
  data-hydrate-component="OrderPage"
  style="min-height: 60vh;">
  <!-- React will render the full order confirmation content here -->
</div>

<?php
// Render the theme footer.
$view->renderFooter();
?>