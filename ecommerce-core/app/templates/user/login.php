<?php

/**
 * Template Name: User - Login / Register
 *
 * This template is for displaying the login and registration forms for guest users.
 * Redirect logic is handled by the ThemeSetup class.
 */

global $container;
$view = $container->get('view');

// Render the theme header.
$view->renderHeader();
?>

<div
  id="auth-forms-root"
  class="login-page"
  data-hydrate-component="AuthForms"
  style="min-height: 60vh;">
  <!-- The AuthForms React component will hydrate here. -->
</div>

<?php
// Render the theme footer.
$view->renderFooter();
