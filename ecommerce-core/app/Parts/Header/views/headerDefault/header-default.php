<?php
// Exit if accessed directly.
if (!defined('ABSPATH')) {
  exit;
}

global $container;
$view = $container->get('view');
$headerDataProvider = $container->get('header_data_provider');
$assetManager = $container->get('asset_manager');
$headerData = $headerDataProvider->getHeaderData();

// Prepare args for partials
$partialArgs = [
  'headerData' => $headerData,
  'headerDataProvider' => $headerDataProvider,
  'assetManager' => $assetManager,
  'view' => $view
];

// Include Head
$view->render('app/Parts/Head/head');
?>

<body>
  <?php wp_body_open(); ?>

  <div class="page-wrapper">

    <!-- 1. Render Default Top Bar Partial -->
    <?php $view->render('app/Parts/Header/views/headerDefault/top-bar-default', null, $partialArgs); ?>

    <!-- 2. Main Header Layout (Specific to Default) -->
    <header class="site-header site-header--default">

      <?php do_action('ecommerce_core_header_default_before_main', $headerData); ?>

      <div class="site-header__main">
        <div class="site-header__container">

          <div class="site-header__logo">
            <a href="<?php echo esc_url($headerData['homeUrl']); ?>">
              <?php if ($headerData['logoUrl']) : ?>
                <img src="<?php echo esc_url($headerData['logoUrl']); ?>" alt="<?php echo esc_attr($headerData['siteName']); ?>">
              <?php else : ?>
                <span class="site-title"><?php echo esc_html($headerData['siteName']); ?></span>
              <?php endif; ?>
            </a>
          </div>

          <nav class="desktop-navigation" aria-label="Main navigation">
            <?php
            echo $headerDataProvider->getCachedMenuHtml(
              'primary_menu',
              new \App\Features\Navigation\Walkers\DesktopNavWalker(),
              'desktop-navigation__list'
            );
            ?>
          </nav>

          <div class="header-actions">
            <?php do_action('ecommerce_core_header_actions_start', $headerData); ?>

            <div id="user-actions-root" data-hydrate-component="UserActions"></div>
            <div class="header-actions__mobile">
              <a href="<?php echo esc_url($headerData['userUrl']); ?>" class="user-profile-link" aria-label="<?php echo esc_attr($headerData['userAriaLabel']); ?>">
                <?php echo $assetManager->getIcon('user', 'icon--stroke-thicker'); ?>
              </a>
              <!-- The Trigger: Standard Class .mobile-menu-toggle -->
              <button class="mobile-menu-toggle" aria-label="Toggle Menu">
                <?php echo $assetManager->getIcon('bars', 'icon--stroke-thicker'); ?>
              </button>
            </div>

            <?php do_action('ecommerce_core_header_actions_end', $headerData); ?>
          </div>

        </div>
      </div>

      <?php do_action('ecommerce_core_header_default_after_main', $headerData); ?>

    </header>

    <!-- 3. Render Mobile Offcanvas Partial (Reusable from Views) -->
    <?php $view->render('app/Parts/Header/views/mobile-offcanvas', null, $partialArgs); ?>

    <main class="page-content">