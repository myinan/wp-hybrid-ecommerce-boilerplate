<?php

/**
 * Template Name: Services Archive
 */

global $container;
$view = $container->get('view');
$pagePartialsDataProvider = $container->get('page_partials_data_provider');

$view->renderHeader();

// 1. Page Banner
$bannerData = $pagePartialsDataProvider->getPageBannerData();
$view->render('app/Partials/PageContent/views/page-banner', null, ['data' => $bannerData]);

// 2. Services Grid
$archiveData = $pagePartialsDataProvider->getPostTypeArchiveData([
  'post_type' => 'hizmet',
  'posts_per_page' => 8
]);

// Determine which partial to render (extendible via client theme)
$partialPath = apply_filters('ecommerce_core_archive_partial_path', 'app/Partials/PageContent/views/archive-grid', 'hizmet');

$view->render($partialPath, null, ['data' => $archiveData]);

$view->renderFooter();
