<?php

/**
 * Post Content Single Image Partial.
 * Renders a single image with a BEM class structure.
 *
 * @var array $args The arguments passed to the partial.
 */

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

$data = $args['data'] ?? [];
$image = $data['image'] ?? null;

if (empty($image) || empty($image['url'])) {
  return;
}
?>
<!-- begin::Post Content Single Image -->
<div class="post-content-image">
  <figure class="post-content-image__figure">
    <img src="<?php echo esc_url($image['url']); ?>" alt="<?php echo esc_attr($image['alt']); ?>" class="post-content-image__img">
    <?php if (!empty($image['caption'])) : ?>
      <figcaption class="post-content-image__caption"><?php echo esc_html($image['caption']); ?></figcaption>
    <?php endif; ?>
  </figure>
</div>
<!-- end::Post Content Single Image -->