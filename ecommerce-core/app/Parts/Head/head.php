<?php

/**
 * The <head> section of the HTML document.
 */

// Exit if accessed directly.
if (!defined('ABSPATH')) {
  exit;
}

// Get the data provider from the global DI container.
global $container;
$headDataProvider = $container->get('head_data_provider');

?>
<!DOCTYPE html>
<html <?php echo $headDataProvider->createHtmlAttributes(); ?>>

<head>
  <?php do_action('ecommerce_core_head_top'); ?>

  <meta charset="<?php bloginfo('charset'); ?>">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <?php
  // Output the title tag using the HeadDataProvider
  echo $headDataProvider->getPageTitleHtml();

  // Output favicon links
  echo $headDataProvider->getFaviconLinksHtml();

  // Standard Meta Description (Critical for Sitelink snippets)
  echo $headDataProvider->getMetaDescriptionHtml();

  // --- Social Media Tags (Open Graph / Twitter) ---
  echo $headDataProvider->getSocialMetaTagsHtml();

  // --- JSON-LD Structured Data ---
  echo $headDataProvider->getJsonLdHtml();

  // --- START: SEO Language Tags ---
  // The Data Provider gives us the data, and the View (this file) renders it.
  $seoData = $headDataProvider->getSeoLanguageData();

  // 1. Output hreflang tags
  if (!empty($seoData['hreflang'])) {
    foreach ($seoData['hreflang'] as $hreflang) {
      echo '<link rel="alternate" hreflang="' . esc_attr($hreflang['lang']) . '" href="' . esc_url($hreflang['url']) . '" />' . "\n";
    }
  }

  // 2. Output Canonical Tag
  if (!empty($seoData['canonical'])) {
    echo '<link rel="canonical" href="' . esc_url($seoData['canonical']) . '" />' . "\n";
  }
  // --- END: SEO Language Tags ---

  // Custom action hook for theme injections right before standard WP scripts
  do_action('ecommerce_core_head_bottom');

  // WordPress critical head actions
  wp_head();
  ?>
</head>