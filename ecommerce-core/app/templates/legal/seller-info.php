<?php

/**
 * Template Name: Legal - Seller Info
 */

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

global $container;
$view = $container->get('view');
$assetManager = $container->get('asset_manager');
$dataTranslator = $container->get('data_translator');

// Retrieve data from ACF Options
$companyName = get_field('seller_company_name', 'option');
$address     = get_field('seller_address', 'option');
$phone       = get_field('seller_phone', 'option');
$email       = get_field('seller_email', 'option');
$mersis      = get_field('seller_mersis', 'option');

// Retrieve Dynamic Page Title (Translated)
// This checks for 'page_title_en' etc., falling back to standard WP title if empty.
$translatedTitle = $dataTranslator->getField('page_title', get_the_ID());
$pageTitle = !empty($translatedTitle) ? $translatedTitle : get_the_title();

// Render the theme header.
$view->renderHeader();
?>

<div class="seller-info-page">
  <div class="seller-info-page__container">
    <h1 class="seller-info-page__title"><?php echo esc_html($pageTitle); ?></h1>

    <div class="seller-info-page__card">
      <div class="seller-info-page__header">
        <h2 class="seller-info-page__company-name"><?php echo esc_html($companyName); ?></h2>
      </div>

      <div class="seller-info-page__body">
        <div class="seller-info-page__item">
          <div class="seller-info-page__icon">
            <?php echo $assetManager->getIcon('map-pin-filled', 'icon--filled'); ?>
          </div>
          <div class="seller-info-page__details">
            <span class="seller-info-page__label"><?php echo esc_html($view->t('contactPage.addressLabel')); ?></span>
            <p><?php echo nl2br(esc_html($address)); ?></p>
          </div>
        </div>

        <div class="seller-info-page__item">
          <div class="seller-info-page__icon">
            <?php echo $assetManager->getIcon('phone-filled', 'icon--filled'); ?>
          </div>
          <div class="seller-info-page__details">
            <span class="seller-info-page__label"><?php echo esc_html($view->t('contactPage.phoneLabel')); ?></span>
            <a href="tel:<?php echo esc_attr(str_replace(' ', '', $phone)); ?>"><?php echo esc_html($phone); ?></a>
          </div>
        </div>

        <div class="seller-info-page__item">
          <div class="seller-info-page__icon">
            <?php echo $assetManager->getIcon('envelope-filled', 'icon--filled'); ?>
          </div>
          <div class="seller-info-page__details">
            <span class="seller-info-page__label"><?php echo esc_html($view->t('contactPage.emailLabel')); ?></span>
            <a href="mailto:<?php echo esc_attr($email); ?>"><?php echo esc_html($email); ?></a>
          </div>
        </div>

        <?php if ($mersis) : ?>
          <div class="seller-info-page__item">
            <div class="seller-info-page__icon">
              <?php echo $assetManager->getIcon('building-library', 'icon--stroke-thick'); ?>
            </div>
            <div class="seller-info-page__details">
              <span class="seller-info-page__label">MERSIS No</span>
              <p><?php echo esc_html($mersis); ?></p>
            </div>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<?php
// Render the theme footer.
$view->renderFooter();
