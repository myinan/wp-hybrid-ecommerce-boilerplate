<?php

/**
 * The template for the coming soon page.
 * This is a standalone HTML document and does not include the theme header/footer.
 */

// Get required services from the DI container.
global $container;
$view = $container->get('view');
$headDataProvider = $container->get('head_data_provider');

// Fetch data using services and WordPress functions.
$comingSoonTitle = $view->t('comingSoonPage.title');
$comingSoonMessage = $view->t('comingSoonPage.message');
$headerLogoUrl = function_exists('get_field') ? get_field('theme_header_logo', 'option') : '';
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>

<head>
  <meta charset="<?php bloginfo('charset'); ?>">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <?php
  // Use HeadDataProvider to generate the title tag for consistency.
  echo $headDataProvider->getPageTitleHtml();

  // Use HeadDataProvider for the favicon.
  echo $headDataProvider->getFaviconLinksHtml();

  // Crucial for enqueuing styles (like the vendor theme's CSS).
  wp_head();
  ?>
  <style>
    /* Basic styles for centering the content */
    body {
      display: flex;
      justify-content: center;
      align-items: center;
      min-height: 100vh;
      text-align: center;
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif, "Apple Color Emoji", "Segoe UI Emoji", "Segoe UI Symbol";
      background-color: #f8f9fa;
      color: #333;
    }

    .coming-soon__container {
      max-width: 600px;
      padding: 2rem;
    }

    .coming-soon__logo img {
      max-width: 150px;
      height: auto;
      margin-bottom: 2rem;
    }

    .coming-soon__title {
      font-size: 2.5rem;
      font-weight: 600;
      margin-bottom: 1rem;
    }

    .coming-soon__message {
      font-size: 1.1rem;
      line-height: 1.6;
      color: #555;
    }
  </style>
</head>

<body <?php body_class('coming-soon-page'); ?>>

  <div class="coming-soon__container">
    <?php if (!empty($headerLogoUrl)) : ?>
      <div class="coming-soon__logo">
        <img src="<?php echo esc_url($headerLogoUrl); ?>" alt="<?php bloginfo('name'); ?> Logo">
      </div>
    <?php endif; ?>
    <h1 class="coming-soon__title"><?php echo esc_html($comingSoonTitle); ?></h1>
    <p class="coming-soon__message"><?php echo esc_html($comingSoonMessage); ?></p>
  </div>

  <?php
  // Necessary for enqueuing footer scripts, if any are needed.
  wp_footer();
  ?>
</body>

</html>