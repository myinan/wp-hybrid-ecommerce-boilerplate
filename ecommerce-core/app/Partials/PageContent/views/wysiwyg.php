<?php

/**
 * WYSIWYG Content Partial
 *
 * This partial receives its data from the PartialsDataProvider.
 * Block: .wysiwyg-content
 *
 * @var \App\Core\View $view The View object is passed in by the parent template.
 * @var array $args The arguments passed to the partial. It should contain a 'data' key with the content.
 */

// Exit if accessed directly.
if (!defined('ABSPATH')) {
  exit;
}

// Extract the data array passed from the parent template.
$data = $args['data'] ?? [];

// Don't render the section if the content is empty.
if (empty($data['content'])) {
  return;
}
?>
<section class="wysiwyg-content">
  <div class="wysiwyg-content__container">
    <?php echo wp_kses_post($data['content']); ?>
  </div>
</section>