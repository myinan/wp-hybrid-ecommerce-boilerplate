<?php

/**
 * Template Name: Projects Archive
 */

global $container;
$view = $container->get('view');
$pagePartialsDataProvider = $container->get('page_partials_data_provider');
$templateCacheService = $container->get('template_cache_service');

// Render the theme header.
$view->renderHeader();

// Find the ID of the page that is using this template to get its ACF fields (Cached)
$controlling_page_id = $templateCacheService->getPageIdByTemplate('app/templates/project/archive-projects.php');

// Now, loop through the flexible content of that specific page.
if ($controlling_page_id && have_rows('page_content_sections', $controlling_page_id)) {
  while (have_rows('page_content_sections', $controlling_page_id)) {
    the_row();
    $layout = get_row_layout();

    if ($layout === 'page_banner_section') {
      $bannerData = $pagePartialsDataProvider->getPageBannerData();
      $view->render('app/Partials/PageContent/views/page-banner', null, ['data' => $bannerData]);
    }
  }
}

// Fetch data for the masonry layout.
$masonryData = $pagePartialsDataProvider->getPostTypeArchiveData([
  'post_type' => 'proje',
]);

// Prepare data key for the masonry partial.
if (!empty($masonryData['posts'])) {
  $masonryData['projects'] = $masonryData['posts'];
  unset($masonryData['posts']);
}

// Determine which partial to render (extendible via client theme)
$partialPath = apply_filters('ecommerce_core_archive_partial_path', 'app/Partials/PageContent/views/archive-masonry', 'proje');

// Render the masonry partial.
$view->render($partialPath, null, ['data' => $masonryData]);

// Render the theme footer.
$view->renderFooter();
