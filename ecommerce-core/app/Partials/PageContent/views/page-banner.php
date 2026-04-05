<?php

/**
 * Page Banner Partial
 * Renders a generic banner with a dynamic title and breadcrumbs.
 */
if (!defined('ABSPATH')) exit;

$data = $args['data'] ?? [];
$title = $data['title'] ?? '';
$breadcrumbs = $data['breadcrumbs'] ?? [];
$bg_image_desktop = $data['background_image'] ?? null;
$bg_image_mobile = $data['background_image_mobile'] ?? null;

if (empty($bg_image_desktop)) {
  return;
}

$lqip_image = $bg_image_mobile ?: $bg_image_desktop;
?>
<section class="page-banner">
  <picture class="page-banner__image-wrapper">
    <?php if ($bg_image_mobile): ?>
      <source
        media="(max-width: 768px)"
        data-srcset="<?php echo esc_attr(wp_get_attachment_image_srcset($bg_image_mobile['ID'], 'full')); ?>"
        data-sizes="auto">
    <?php endif; ?>

    <source
      media="(min-width: 769px)"
      data-srcset="<?php echo esc_attr(wp_get_attachment_image_srcset($bg_image_desktop['ID'], 'full')); ?>"
      data-sizes="auto">

    <img
      src="<?php echo esc_url($lqip_image['sizes']['thumbnail']); ?>"
      data-src="<?php echo esc_url($bg_image_desktop['url']); ?>"
      class="lazyload page-banner__image"
      alt="<?php echo esc_attr($bg_image_desktop['alt']); ?>">
  </picture>

  <div class="page-banner__overlay"></div>
  <div class="page-banner__container">
    <div class="page-banner__content">
      <h1 class="page-banner__title"><?php echo esc_html($title); ?></h1>

      <?php if (!empty($breadcrumbs)) : ?>
        <nav class="page-banner__breadcrumbs" aria-label="Breadcrumb">
          <ol>
            <?php foreach ($breadcrumbs as $index => $crumb) : ?>
              <li>
                <?php if (!empty($crumb['url'])) : ?>
                  <a href="<?php echo esc_url($crumb['url']); ?>">
                    <?php if ($index === 0) : ?>
                      <i class="fas fa-home" aria-hidden="true"></i>
                    <?php endif; ?>
                    <?php echo esc_html($crumb['title']); ?>
                  </a>
                <?php else : ?>
                  <span aria-current="page"><?php echo esc_html($crumb['title']); ?></span>
                <?php endif; ?>
              </li>
            <?php endforeach; ?>
          </ol>
        </nav>
      <?php endif; ?>
    </div>
  </div>
</section>