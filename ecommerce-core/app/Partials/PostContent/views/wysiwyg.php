<?php

/**
 * WYSIWYG Content Partial for Post Content.
 * Renders rich text content from an ACF WYSIWYG field, refactored to BEM.
 *
 * @var array $args The arguments passed to the partial.
 */

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

$data = $args['data'] ?? [];
$content = $data['content'] ?? '';

if (empty($content)) {
  return;
}
?>
<!-- begin::Post Content WYSIWYG -->
<div class="post-content-wysiwyg">
  <?php echo wp_kses_post($content); ?>
</div>
<!-- end::Post Content WYSIWYG -->