<?php

/**
 * Template Name: User - Forgot Password
 */

if (!defined('ABSPATH')) {
  exit;
}

// Redirect logged-in users to My Account
if (is_user_logged_in()) {
  $my_account_page_id = get_option('woocommerce_myaccount_page_id');
  if ($my_account_page_id) {
    wp_safe_redirect(get_permalink($my_account_page_id));
    exit;
  }
}

global $container;
$view = $container->get('view');

// Render the theme header.
$view->renderHeader();
?>

<div class="auth-forms-container">
  <div class="auth-card">
    <div class="auth-card__content">
      <!-- React Hydration Root -->
      <div id="forgot-password-form-root" data-hydrate-component="ForgotPasswordForm"></div>
    </div>
  </div>
</div>

<?php
// Render the theme footer.
$view->renderFooter();
