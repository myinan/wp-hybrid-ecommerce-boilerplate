<?php

/**
 * Single Product View Template
 *
 * This template serves as a container for the React 'ProductSingle' component.
 * It provides a root element with a `data-product-id` attribute, allowing React
 * to take over rendering, data fetching, and interactivity for the single product view.
 */

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

// Get services from the global DI container.
global $container;
$view = $container->get('view');

// Render the theme header.
$view->renderHeader();

// The main loop is necessary for WordPress to know the global post context.
while (have_posts()) : the_post();
?>

  <!-- Root container for the React ProductSingle component to hydrate -->
  <div
    id="product-single-root"
    class="product-single"
    data-hydrate-component="ProductSingle"
    data-product-id="<?php echo get_the_ID(); ?>"
    style="min-height: 65vh;">
    <!-- React will render the full single product page content here -->
  </div>

<?php
endwhile; // End of the loop.

// Render the theme footer.
$view->renderFooter();
?>