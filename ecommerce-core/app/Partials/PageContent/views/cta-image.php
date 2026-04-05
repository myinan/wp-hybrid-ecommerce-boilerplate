<?php

/**
 * Call To Action (Image) Partial
 *
 * Renders a full-width call to action section with a responsive background image using lazysizes.
 *
 * @var \App\Core\View $view The View object.
 * @var array $args The arguments passed to the partial.
 */

if (!defined('ABSPATH')) {
  exit;
}

$data = $args['data'] ?? [];
$bg_image_desktop = $data['background_image_desktop'] ?? null;
$bg_image_mobile = $data['background_image_mobile'] ?? $bg_image_desktop; // Fallback to desktop image
$title = $data['title'] ?? '';
$button = $data['button'] ?? [];

// Do not render if essential data is missing.
if (empty($bg_image_desktop) || empty($title) || empty($button['url']) || empty($button['title'])) {
  return;
}

// Low-quality placeholder for the main img tag
$lqip_image = $bg_image_mobile ?: $bg_image_desktop;
?>
<!-- begin::CTA Image -->
<section class="cta-image">
  <picture class="cta-image__picture">
    <?php if ($bg_image_mobile && $bg_image_mobile['ID'] !== $bg_image_desktop['ID']): ?>
      <source
        media="(max-width: 768px)"
        data-srcset="<?php echo esc_attr(wp_get_attachment_image_srcset($bg_image_mobile['ID'], 'large')); ?>"
        data-sizes="auto">
    <?php endif; ?>
    <source
      media="(min-width: 769px)"
      data-srcset="<?php echo esc_attr(wp_get_attachment_image_srcset($bg_image_desktop['ID'], 'full')); ?>"
      data-sizes="auto">

    <img
      src="<?php echo esc_url($lqip_image['sizes']['thumbnail']); ?>"
      data-src="<?php echo esc_url($bg_image_desktop['url']); ?>"
      class="lazyload cta-image__image"
      alt="<?php echo esc_attr($bg_image_desktop['alt']); ?>">
  </picture>

  <div class="cta-image__overlay"></div>
  <div class="cta-image__container">
    <h2 class="cta-image__title"><?php echo esc_html($title); ?></h2>
    <a href="<?php echo esc_url($button['url']); ?>"
      target="<?php echo esc_attr($button['target'] ?: '_self'); ?>"
      class="cta-image__button">
      <?php echo esc_html($button['title']); ?>
    </a>
  </div>
</section>
<!-- end::CTA Image -->