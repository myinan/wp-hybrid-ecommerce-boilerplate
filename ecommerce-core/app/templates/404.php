<?php

/**
 * The template for displaying 404 pages (not found).
 * This version uses the theme header/footer but has minimal, inline-styled content
 * for robustness and simplicity.
 */

// Get required services from the DI container.
global $container;
$view = $container->get('view');

// Set a 404 header status before any content is sent.
status_header(404);

// Render the theme header.
$view->renderHeader();

// Fetch translated strings for the content.
$pageTitle  = $view->t('404Page.title');
$message    = $view->t('404Page.message');
$buttonText = $view->t('404Page.buttonText');
?>

<main class="main-404" style="text-align: center; display: flex; align-items: center; justify-content: center; min-height: 60vh; padding: 2rem 1rem;">
  <div class="container-404" style="max-width: 600px;">

    <h1 style="font-size: 8rem; font-weight: 700; line-height: 1; margin: 0 0 1rem 0; color: #00b237;">
      404
    </h1>

    <h2 style="font-size: 2rem; font-weight: 600; margin: 0 0 1rem 0; color: #191919;">
      <?php echo esc_html($pageTitle); ?>
    </h2>

    <p style="font-size: 1.1rem; line-height: 1.6; margin: 0 0 2.5rem 0; color: #757575;">
      <?php echo esc_html($message); ?>
    </p>

    <a href="<?php echo esc_url(home_url('/')); ?>" style="display: inline-block; padding: 0.8rem 1.8rem; font-size: 1rem; font-weight: 600; color: #ffffff; background-color: #00b237; border-radius: 4px; text-decoration: none; transition: background-color 0.2s ease;">
      <?php echo esc_html($buttonText); ?>
    </a>

  </div>
</main>

<?php
// Render the theme footer.
$view->renderFooter();
