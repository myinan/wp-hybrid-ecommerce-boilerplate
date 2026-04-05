<?php

/**
 * Template Name: Contact
 */

global $container;
$view = $container->get('view');
$pagePartialsDataProvider = $container->get('page_partials_data_provider');
$assetManager = $container->get('asset_manager');

// Render the theme header.
$view->renderHeader();

// Loop through flexible content fields to find the banner.
if (have_rows('page_content_sections')) {
  while (have_rows('page_content_sections')) {
    the_row();
    $layout = get_row_layout();

    // We only care about the banner layout on this page.
    if ($layout === 'page_banner_section') {
      $bannerData = $pagePartialsDataProvider->getPageBannerData();
      $view->render('app/Partials/PageContent/views/page-banner', null, ['data' => $bannerData]);
      // Break after finding the banner if you only expect one at the top.
      break;
    }
  }
}

// Fetch contact data from ACF Options Page
$address = get_field('theme_address_1', 'option');
$phone1 = get_field('theme_phone_1', 'option');
$email = get_field('theme_email_1', 'option');
$googleMapsUrl = get_field('theme_google_maps_embed_url', 'option');

?>

<div class="contact-page">
  <div class="contact-page__container">

    <!-- ROW 1: Info & Form -->
    <div class="contact-page__grid">

      <!-- Column 1: Information -->
      <div class="contact-page__info">
        <h2 class="contact-page__section-title"><?php echo esc_html($view->t('contactPage.infoTitle')); ?></h2>

        <div class="contact-page__info-list">
          <!-- Address -->
          <?php if ($address) : ?>
            <div class="contact-page__info-item">
              <div class="contact-page__icon-wrapper">
                <?php echo $assetManager->getIcon('map-pin-filled', 'icon--filled'); ?>
              </div>
              <div class="contact-page__info-content">
                <span class="contact-page__label"><?php echo esc_html($view->t('contactPage.addressLabel')); ?></span>
                <p class="contact-page__text"><?php echo nl2br(esc_html($address)); ?></p>
              </div>
            </div>
          <?php endif; ?>

          <!-- Phone -->
          <?php if ($phone1) : ?>
            <div class="contact-page__info-item">
              <div class="contact-page__icon-wrapper">
                <?php echo $assetManager->getIcon('phone-filled', 'icon--filled'); ?>
              </div>
              <div class="contact-page__info-content">
                <span class="contact-page__label"><?php echo esc_html($view->t('contactPage.phoneLabel')); ?></span>
                <a href="tel:<?php echo esc_attr(str_replace(' ', '', $phone1)); ?>" class="contact-page__link">
                  <?php echo esc_html($phone1); ?>
                </a>
              </div>
            </div>
          <?php endif; ?>

          <!-- Email -->
          <?php if ($email) : ?>
            <div class="contact-page__info-item">
              <div class="contact-page__icon-wrapper">
                <?php echo $assetManager->getIcon('envelope-filled', 'icon--filled'); ?>
              </div>
              <div class="contact-page__info-content">
                <span class="contact-page__label"><?php echo esc_html($view->t('contactPage.emailLabel')); ?></span>
                <a href="mailto:<?php echo esc_attr($email); ?>" class="contact-page__link">
                  <?php echo esc_html($email); ?>
                </a>
              </div>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Column 2: Contact Form (Hydrated) -->
      <div class="contact-page__form">
        <div id="contact-form-root" data-hydrate-component="ContactForm"></div>
      </div>

    </div>
  </div>

  <!-- ROW 2: Google Map -->
  <?php if ($googleMapsUrl) : ?>
    <div class="contact-page__map">
      <iframe
        src="<?php echo esc_url($googleMapsUrl); ?>"
        width="100%"
        height="100%"
        style="border:0;"
        allowfullscreen=""
        loading="lazy"
        referrerpolicy="no-referrer-when-downgrade">
      </iframe>
    </div>
  <?php endif; ?>

</div>

<?php
// Render the theme footer.
$view->renderFooter();
?>