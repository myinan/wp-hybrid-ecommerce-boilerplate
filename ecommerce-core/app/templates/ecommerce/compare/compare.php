<?php

/**
 * Template Name: Compare Page
 *
 * The template for displaying the product comparison page.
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

// Get the ID of the page designated as the Compare page via template
$compare_page_id = $templateCacheService->getPageIdByTemplate('app/templates/ecommerce/compare/compare.php');

if ($compare_page_id && have_rows('page_content_sections', $compare_page_id)) {
  while (have_rows('page_content_sections', $compare_page_id)) {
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

<!-- Root container for the React Compare Page component to hydrate -->
<div
  id="compare-page-root"
  class="compare-page-container"
  data-hydrate-component="ComparePage"
  style="min-height: 60vh;">
  <!-- React will render the full compare page content here -->
</div>

<?php
// Render the theme footer.
$view->renderFooter();
?>