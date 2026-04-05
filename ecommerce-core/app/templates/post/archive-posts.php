<?php

/**
 * The template for displaying the posts archive (blog index).
 * This template is forced by ThemeSetup.php for the page designated as the "Posts page".
 */

global $container;
$view = $container->get('view');
$pagePartialsDataProvider = $container->get('page_partials_data_provider');

// Render the theme header.
$view->renderHeader();


// Get the ID of the page designated as the "Posts page" in Settings > Reading.
$blog_page_id = get_option('page_for_posts');

// Now, loop through the flexible content of that specific page.
if ($blog_page_id && have_rows('page_content_sections', $blog_page_id)) {
  while (have_rows('page_content_sections', $blog_page_id)) {
    the_row();
    $layout = get_row_layout();

    if ($layout === 'page_banner_section') {
      $bannerData = $pagePartialsDataProvider->getPageBannerData();
      $view->render('app/Partials/PageContent/views/page-banner', null, ['data' => $bannerData]);
    }
  }
}


// Fetch data for the main post archive list.
$archiveData = $pagePartialsDataProvider->getPostTypeArchiveData(['post_type' => 'post']);

// Determine which partial to render (extendible via client theme)
$partialPath = apply_filters('ecommerce_core_archive_partial_path', 'app/Partials/PageContent/views/archive-list', 'post');

// Render the list partial with the fetched data.
$view->render($partialPath, null, ['data' => $archiveData]);

// Render the theme footer.
$view->renderFooter();
