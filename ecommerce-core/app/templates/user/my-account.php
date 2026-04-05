<?php

/**
 * The template for displaying the "My Account" page for logged-in users.
 * Redirect logic is handled by the ThemeSetup class.
 */

global $container;
$view = $container->get('view');

// Render the theme header.
$view->renderHeader();
?>

<div
  id="profile-dashboard-root"
  class="my-account-page"
  data-hydrate-component="ProfileDashboard"
  style="min-height: 60vh;">
  <!-- The ProfileDashboard React component will hydrate here. -->
</div>

<?php
// Render the theme footer.
$view->renderFooter();
