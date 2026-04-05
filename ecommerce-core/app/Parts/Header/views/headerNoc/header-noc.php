<?php

if (!defined('ABSPATH')) {
  exit;
}

global $container;
$view = $container->get('view');
$headerDataProvider = $container->get('header_data_provider');
$assetManager = $container->get('asset_manager');
$headerData = $headerDataProvider->getHeaderData();

$partialArgs = [
  'headerData' => $headerData,
  'headerDataProvider' => $headerDataProvider,
  'assetManager' => $assetManager,
  'view' => $view
];

$view->render('app/Parts/Head/head');
?>

<body>
  <?php wp_body_open(); ?>

  <div class="page-wrapper">

    <!-- 1. Top Bar NOC -->
    <?php $view->render('app/Parts/Header/views/headerNoc/top-bar-noc', null, $partialArgs); ?>

    <!-- 2. Main Header NOC -->
    <header class="site-header site-header--noc">

      <?php do_action('ecommerce_core_header_noc_before_sticky', $headerData); ?>

      <!-- Sticky Header Bar -->
      <div class="header-noc__sticky">
        <div class="header-noc__container">
          <!-- Logo Left -->
          <div class="header-noc__logo">
            <a href="<?php echo esc_url($headerData['homeUrl']); ?>">
              <?php if ($headerData['logoUrl']) : ?>
                <img src="<?php echo esc_url($headerData['logoUrl']); ?>" alt="<?php echo esc_attr($headerData['siteName']); ?>">
              <?php else : ?>
                <span class="site-title"><?php echo esc_html($headerData['siteName']); ?></span>
              <?php endif; ?>
            </a>
          </div>

          <!-- Navigation Center -->
          <nav class="desktop-navigation" aria-label="Sticky navigation">
            <?php
            echo $headerDataProvider->getCachedMenuHtml(
              'primary_menu',
              new \App\Features\Navigation\Walkers\DesktopNavWalker(),
              'desktop-navigation__list'
            );
            ?>
          </nav>

          <!-- Actions Right (Now matching main header structure) -->
          <div class="header-noc__actions">
            <?php do_action('ecommerce_core_header_actions_start', $headerData); ?>

            <div id="user-actions-sticky-root" data-hydrate-component="UserActions"></div>
            <div class="header-actions__mobile">
              <a href="<?php echo esc_url($headerData['userUrl']); ?>" class="user-profile-link" aria-label="<?php echo esc_attr($headerData['userAriaLabel']); ?>">
                <?php echo $assetManager->getIcon('user', 'icon--stroke-thicker'); ?>
              </a>
              <button class="mobile-menu-toggle" aria-label="Toggle Menu">
                <?php echo $assetManager->getIcon('bars', 'icon--stroke-thicker'); ?>
              </button>
            </div>

            <?php do_action('ecommerce_core_header_actions_end', $headerData); ?>
          </div>
        </div>
      </div>

      <!-- Middle Section: White Background -->
      <div class="header-noc__middle">
        <div class="header-noc__container">

          <!-- Left: Phone -->
          <div class="header-noc__contact">
            <?php if (!empty($headerData['contactDetails']['phone1'])): ?>
              <div class="header-noc__contact-icon">
                <?php echo $assetManager->getIcon('phone-filled', 'icon--stroke-thick'); ?>
              </div>
              <div class="header-noc__contact-separator"></div>
              <div class="header-noc__contact-info">
                <span class="label"><?php echo esc_html($view->t('header.noc.onlineSupport')); ?></span>
                <a href="tel:<?php echo esc_attr(str_replace(' ', '', $headerData['contactDetails']['phone1'])); ?>" class="phone">
                  <?php echo esc_html($headerData['contactDetails']['phone1']); ?>
                </a>
              </div>
            <?php endif; ?>
          </div>

          <!-- Center: Logo -->
          <div class="header-noc__logo">
            <a href="<?php echo esc_url($headerData['homeUrl']); ?>">
              <?php if ($headerData['logoUrl']) : ?>
                <img src="<?php echo esc_url($headerData['logoUrl']); ?>" alt="<?php echo esc_attr($headerData['siteName']); ?>">
              <?php else : ?>
                <span class="site-title"><?php echo esc_html($headerData['siteName']); ?></span>
              <?php endif; ?>
            </a>
          </div>

          <!-- Right: Actions -->
          <div class="header-noc__actions">
            <?php do_action('ecommerce_core_header_actions_start', $headerData); ?>

            <div id="user-actions-root" data-hydrate-component="UserActions"></div>
            <div class="header-actions__mobile">
              <a href="<?php echo esc_url($headerData['userUrl']); ?>" class="user-profile-link" aria-label="<?php echo esc_attr($headerData['userAriaLabel']); ?>">
                <?php echo $assetManager->getIcon('user', 'icon--stroke-thicker'); ?>
              </a>
              <button class="mobile-menu-toggle" aria-label="Toggle Menu">
                <?php echo $assetManager->getIcon('bars', 'icon--stroke-thicker'); ?>
              </button>
            </div>

            <?php do_action('ecommerce_core_header_actions_end', $headerData); ?>
          </div>

        </div>
      </div>

      <!-- Bottom Section: Black Background -->
      <div class="header-noc__bottom">
        <div class="header-noc__container">
          <nav class="desktop-navigation" aria-label="Main navigation">
            <?php
            echo $headerDataProvider->getCachedMenuHtml(
              'primary_menu',
              new \App\Features\Navigation\Walkers\DesktopNavWalker(),
              'desktop-navigation__list'
            );
            ?>
          </nav>
        </div>
      </div>

      <?php do_action('ecommerce_core_header_noc_after_bottom', $headerData); ?>

    </header>

    <?php $view->render('app/Parts/Header/views/mobile-offcanvas', null, $partialArgs); ?>

    <main class="page-content">