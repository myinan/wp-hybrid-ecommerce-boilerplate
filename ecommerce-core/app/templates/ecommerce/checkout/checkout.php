<?php

/**
 * The template for displaying the checkout page.
 * Loaded automatically via ThemeSetup.php when is_checkout() is true.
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

// Get the ID of the page designated as the Checkout page
$checkout_page_id = wc_get_page_id('checkout');
if ($checkout_page_id && have_rows('page_content_sections', $checkout_page_id)) {
  while (have_rows('page_content_sections', $checkout_page_id)) {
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

<!-- Root container for the React Checkout Page component to hydrate -->
<div
  id="checkout-page-root"
  class="checkout-page-container"
  data-hydrate-component="CheckoutPage"
  style="min-height: 60vh;">
  <!-- React will render the full checkout page content here -->
</div>

<?php
// Render the theme footer.
$view->renderFooter();
?>