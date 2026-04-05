<?php

/**
 * Hero Slider Partial
 * Renders a full-width Swiper slider with viewport-aware images.
 * 
 * Logic: 
 * - All translations and dynamic link titles are pre-resolved by PagePartialsDataProvider.
 * - If no URL is provided, the slide is a <div> instead of an <a>.
 * - If no text content (Title, Subtitle, Button) is provided, the overlay and content blocks are omitted.
 * 
 * @var \App\Core\View $view The View object.
 * @var array $args The arguments passed to the partial.
 */

if (!defined('ABSPATH')) {
  exit;
}

$data = $args['data'] ?? [];
$slides = $data['slides'] ?? [];

global $container;
$assetManager = $container->get('asset_manager');

// Do not render the section if there are no slides.
if (empty($slides)) {
  return;
}
?>
<!-- begin::Hero Slider -->
<section class="hero-slider">
  <div class="swiper">
    <div class="swiper-wrapper">
      <?php foreach ($slides as $slide) : ?>
        <?php
        // 1. Image Data
        $imageDesktop = $slide['image_desktop'] ?? null;
        $imageMobile = $slide['image_mobile'] ?? $imageDesktop;

        if (empty($imageDesktop)) continue;

        // 2. Link Data (Pre-resolved by resolveLinkTitle in DataProvider)
        $linkData = $slide['link'] ?? [];
        $url = $linkData['url'] ?? '';
        $target = $linkData['target'] ?? '_self';
        $hasLink = !empty($url);

        // 3. Content Data (Pre-translated by DataProvider)
        $subTitle = $slide['sub_title'] ?? '';
        $title = $slide['title'] ?? '';
        $buttonText = $slide['button_text'] ?? '';

        // Fallback: If "Button Text" field is empty, use the title from the resolved link
        if (empty($buttonText) && !empty($linkData['title'])) {
          $buttonText = $linkData['title'];
        }

        // Logic check: Do we have any text to display?
        $hasContent = !empty($subTitle) || !empty($title) || !empty($buttonText);

        // Determine wrapper tag and attributes
        $wrapperTag = $hasLink ? 'a' : 'div';
        $wrapperClass = 'swiper-slide hero-slider__slide';
        if ($hasLink) $wrapperClass .= ' hero-slider__slide--has-link';
        ?>

        <<?php echo $wrapperTag; ?>
          class="<?php echo esc_attr($wrapperClass); ?>"
          <?php echo $hasLink ? 'href="' . esc_url($url) . '" target="' . esc_attr($target) . '"' : ''; ?>>

          <picture class="hero-slider__picture">
            <source media="(max-width: 768px)" srcset="<?php echo esc_url($imageMobile['url']); ?>">
            <img
              src="<?php echo esc_url($imageDesktop['url']); ?>"
              alt="<?php echo esc_attr($imageDesktop['alt'] ?: $title); ?>"
              class="hero-slider__image"
              loading="lazy">
          </picture>

          <?php if ($hasContent) : ?>
            <div class="hero-slider__overlay"></div>

            <div class="hero-slider__content">
              <?php if ($title) : ?>
                <h1 class="hero-slider__title"><?php echo wp_kses_post($title); ?></h1>
              <?php endif; ?>

              <?php if ($subTitle) : ?>
                <p class="hero-slider__sub-title"><?php echo esc_html($subTitle); ?></p>
              <?php endif; ?>

              <?php if ($buttonText) : ?>
                <div class="hero-slider__actions">
                  <span class="hero-slider__button">
                    <?php echo esc_html($buttonText); ?>
                    <?php echo $assetManager->getIcon('arrow-right'); ?>
                  </span>
                </div>
              <?php endif; ?>
            </div>
          <?php endif; ?>

        </<?php echo $wrapperTag; ?>>
      <?php endforeach; ?>
    </div>

    <!-- Pagination Dots -->
    <div class="swiper-pagination"></div>
  </div>
</section>
<!-- end::Hero Slider -->