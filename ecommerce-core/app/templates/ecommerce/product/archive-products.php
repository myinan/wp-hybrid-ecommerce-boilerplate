<?php

/**
 * Archive Products View Template
 */

global $container;
$view = $container->get('view');
$pagePartialsDataProvider = $container->get('page_partials_data_provider');

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

// Render the theme header.
$view->renderHeader();

// Get the ID of the page designated as the Shop
$shop_page_id = wc_get_page_id('shop');
if ($shop_page_id && have_rows('page_content_sections', $shop_page_id)) {
  while (have_rows('page_content_sections', $shop_page_id)) {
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

<!-- Root container for React to hydrate -->
<div
  id="products-archive-root"
  class="products-archive"
  data-hydrate-component="ProductsArchive"
  style="min-height: 65vh;">
  <!-- This div will be hydrated by React -->
</div>

<!-- Empty div as the target for FilterSidebarOffcanvas -->
<div id="filter-sidebar-mobile-portal-root"></div>

<?php
// Render the theme footer.
$view->renderFooter();
?>