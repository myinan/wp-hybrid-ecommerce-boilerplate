<?php

/**
 * Full Width Image Partial
 *
 * Renders a full-width image with a 21:9 aspect ratio on desktop
 * and an optional centered button using Twin Content styling.
 *
 * @var \App\Core\View $view The View object.
 * @var array $args The arguments passed to the partial.
 */

if (!defined('ABSPATH')) exit;

$data = $args['data'] ?? [];
$imageDesktop = $data['image_desktop'] ?? null;
$imageMobile = $data['image_mobile'] ?? $imageDesktop; // Fallback to desktop
$button = $data['button'] ?? null;

if (empty($imageDesktop)) return;

// Low Quality Image Placeholder logic
$lqip = $imageMobile['sizes']['thumbnail'] ?? $imageDesktop['sizes']['thumbnail'] ?? '';
?>

<section class="full-w-img">
  <div class="full-w-img__wrapper">

    <picture class="full-w-img__picture">
      <?php if ($imageMobile && isset($imageMobile['ID']) && $imageMobile['ID'] !== $imageDesktop['ID']): ?>
        <source
          media="(max-width: 768px)"
          data-srcset="<?php echo esc_attr(wp_get_attachment_image_srcset($imageMobile['ID'], 'large')); ?>"
          data-sizes="auto">
      <?php endif; ?>

      <source
        media="(min-width: 769px)"
        data-srcset="<?php echo esc_attr(wp_get_attachment_image_srcset($imageDesktop['ID'], 'full')); ?>"
        data-sizes="auto">

      <img
        src="<?php echo esc_url($lqip); ?>"
        data-src="<?php echo esc_url($imageDesktop['url']); ?>"
        alt="<?php echo esc_attr($imageDesktop['alt'] ?? ''); ?>"
        class="lazyload full-w-img__image">
    </picture>

    <div class="full-w-img__overlay"></div>

    <?php if (!empty($button['url']) && !empty($button['title'])) : ?>
      <a href="<?php echo esc_url($button['url']); ?>"
        target="<?php echo esc_attr($button['target'] ?: '_self'); ?>"
        class="full-w-img__link">
        <?php echo esc_html($button['title']); ?>
      </a>
    <?php endif; ?>

  </div>
</section>