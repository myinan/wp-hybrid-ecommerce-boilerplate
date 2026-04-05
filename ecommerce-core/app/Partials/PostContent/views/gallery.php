<?php

/**
 * Post Content Gallery Partial.
 * Renders a Swiper slider for a collection of images.
 *
 * @var array $args The arguments passed to the partial.
 */

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

$data = $args['data'] ?? [];
$images = $data['images'] ?? [];

if (empty($images)) {
  return;
}
?>

<!-- begin::Post Content Gallery -->
<div class="post-content-gallery">
  <div class="swiper post-content-gallery__slider">
    <div class="swiper-wrapper">
      <?php foreach ($images as $image) : ?>
        <div class="swiper-slide">
          <div class="post-content-gallery__image-wrapper">
            <img
              src="<?php echo esc_url($image['sizes']['large'] ?? $image['url']); ?>"
              alt="<?php echo esc_attr($image['alt']); ?>"
              class="post-content-gallery__image"
              loading="lazy">
          </div>
          <?php if (!empty($image['caption'])) : ?>
            <div class="post-content-gallery__caption">
              <?php echo esc_html($image['caption']); ?>
            </div>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>

    <!-- Navigation Buttons -->
    <div class="swiper-button-prev"></div>
    <div class="swiper-button-next"></div>

    <!-- Pagination -->
    <div class="swiper-pagination"></div>
  </div>
</div>
<!-- end::Post Content Gallery -->