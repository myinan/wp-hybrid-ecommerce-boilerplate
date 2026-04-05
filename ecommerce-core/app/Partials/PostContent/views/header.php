<?php

/**
 * Post Content Header Partial.
 * Renders a header with an optional separator, refactored to BEM.
 *
 * @var array $args The arguments passed to the partial.
 */

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

$data = $args['data'] ?? [];
$title = $data['title'] ?? '';
$show_separator = $data['show_separator'] ?? false;

if (empty($title)) {
  return;
}
?>
<!-- begin::Post Content Header -->
<div class="post-content-header">
  <h3 class="post-content-header__title"><?php echo esc_html($title); ?></h3>
  <?php if ($show_separator) : ?>
    <div class="post-content-header__separator"></div>
  <?php endif; ?>
</div>
<!-- end::Post Content Header -->