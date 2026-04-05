<?php

/**
 * Template Name: Legal - Membership Agreement
 */

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

global $container;
$view = $container->get('view');
$dataTranslator = $container->get('data_translator');

// 1. Calculate Site Data
$siteUrl = home_url();
$siteDomain = parse_url($siteUrl, PHP_URL_HOST);

// 2. Retrieve Seller Info for Placeholders
$sellerReplacements = [
  '{{seller_name}}'            => get_field('seller_company_name', 'option') ?: '',
  '{{seller_data_controller}}' => get_field('seller_data_controller', 'option') ?: '',
  '{{seller_address}}'         => get_field('seller_address', 'option') ?: '',
  '{{seller_phone}}'           => get_field('seller_phone', 'option') ?: '',
  '{{seller_email}}'           => get_field('seller_email', 'option') ?: '',
  '{{seller_mersis}}'          => get_field('seller_mersis', 'option') ?: '',
  // Site Globals
  '{{site_url}}'               => $siteUrl,
  '{{site_domain}}'            => $siteDomain,
];

// 3. Retrieve Dynamic Page Title (Translated)
$translatedTitle = $dataTranslator->getField('page_title', get_the_ID());
$pageTitle = !empty($translatedTitle) ? $translatedTitle : get_the_title();

// 4. Retrieve Membership Agreement Content (Translated)
// Apply wpautop to convert database newlines to HTML paragraphs/breaks
$policyContent = wpautop($dataTranslator->getOption('membership_agreement_template'));

// 5. Perform Replacements
if ($policyContent) {
  $policyContent = html_entity_decode($policyContent, ENT_QUOTES, 'UTF-8');
  $policyContent = str_replace(array_keys($sellerReplacements), array_values($sellerReplacements), $policyContent);
}

// Render the theme header.
$view->renderHeader();
?>

<div class="legal-page">
  <div class="legal-page__container">
    <h1 class="legal-page__title"><?php echo esc_html($pageTitle); ?></h1>

    <div class="legal-page__card">
      <div class="legal-page__body wysiwyg-content">
        <?php if ($policyContent) : ?>
          <?php echo wp_kses_post($policyContent); ?>
        <?php else : ?>
          <p class="legal-page__empty">
            İçerik henüz eklenmemiş.
          </p>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<?php
// Render the theme footer.
$view->renderFooter();
