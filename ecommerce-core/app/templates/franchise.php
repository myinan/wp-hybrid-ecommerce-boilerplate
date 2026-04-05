<?php

/**
 * Template Name: Franchise Application
 */

global $container;
$view = $container->get('view');
$pagePartialsDataProvider = $container->get('page_partials_data_provider');

// Render Header
$view->renderHeader();

// Flexible Content (Banner etc)
if (have_rows('page_content_sections')) {
  while (have_rows('page_content_sections')) {
    the_row();
    $layout = get_row_layout();
    if ($layout === 'page_banner_section') {
      $bannerData = $pagePartialsDataProvider->getPageBannerData();
      $view->render('app/Partials/PageContent/views/page-banner', null, ['data' => $bannerData]);
      break;
    }
  }
}
?>

<div class="franchise-page">
  <div class="franchise-page__container">
    <div class="franchise-page__form-wrapper">
      <div id="franchise-form-root" data-hydrate-component="FranchiseForm"></div>
    </div>
  </div>
</div>

<?php
$view->renderFooter();
