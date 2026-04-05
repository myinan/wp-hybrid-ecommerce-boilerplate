<?php

/**
 * CTA Slider Partial
 * Renders a full-width Swiper slider for calls to action.
 *
 * @var \App\Core\View $view The View object.
 * @var array $args The arguments passed to the partial.
 */

if (!defined('ABSPATH')) {
  exit;
}

$data = $args['data'] ?? [];
$slides = $data['slides'] ?? [];

if (empty($slides)) {
  return;
}
?>
<!-- begin::CTA Slider -->
<section class="cta-slider">
  <div class="swiper">
    <div class="swiper-wrapper">
      <?php foreach ($slides as $slide) : ?>
        <?php
        $image_desktop = $slide['image_desktop'] ?? null;
        $image_mobile = $slide['image_mobile'] ?? $image_desktop; // Fallback to desktop image
        $sub_title = $slide['sub_title'] ?? '';
        $title = $slide['title'] ?? '';

        // Skip slide if there's no main image or it's not an array
        if (empty($image_desktop) || !is_array($image_desktop)) continue;

        // Safely resolve the placeholder image URL
        // Fallback chain: Mobile Thumbnail -> Mobile Full URL -> Desktop Full URL
        $lqip_url = '';
        if (is_array($image_mobile) && isset($image_mobile['sizes']['thumbnail'])) {
          $lqip_url = $image_mobile['sizes']['thumbnail'];
        } elseif (is_array($image_mobile) && isset($image_mobile['url'])) {
          $lqip_url = $image_mobile['url'];
        } else {
          $lqip_url = $image_desktop['url'];
        }
        ?>
        <div class="swiper-slide cta-slider__slide">
          <picture class="cta-slider__image-wrapper">
            <?php if (is_array($image_mobile) && isset($image_mobile['ID']) && $image_mobile['ID'] !== $image_desktop['ID']): ?>
              <source
                media="(max-width: 768px)"
                data-srcset="<?php echo esc_attr(wp_get_attachment_image_srcset($image_mobile['ID'], 'large')); ?>"
                data-sizes="auto">
            <?php endif; ?>
            <source
              media="(min-width: 769px)"
              data-srcset="<?php echo esc_attr(wp_get_attachment_image_srcset($image_desktop['ID'], 'full')); ?>"
              data-sizes="auto">

            <img
              src="<?php echo esc_url($lqip_url); ?>"
              data-src="<?php echo esc_url($image_desktop['url']); ?>"
              class="lazyload cta-slider__image"
              alt="<?php echo esc_attr($image_desktop['alt']); ?>">
          </picture>

          <div class="cta-slider__content">
            <?php if ($sub_title) : ?>
              <h3 class="cta-slider__sub-title"><?php echo esc_html($sub_title); ?></h3>
            <?php endif; ?>

            <?php if ($title) : ?>
              <h2 class="cta-slider__title"><?php echo wp_kses_post($title); ?></h2>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <!-- Pagination -->
    <div class="swiper-pagination"></div>
  </div>
</section>
<!-- end::CTA Slider -->