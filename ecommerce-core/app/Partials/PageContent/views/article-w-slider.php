<?php

/**
 * Article With Slider Partial
 *
 * @var \App\Core\View $view The View object.
 * @var array $args The arguments passed to the partial.
 */

if (!defined('ABSPATH')) exit;

$data = $args['data'] ?? [];
$mediaPosition = $data['media_position'] ?? 'left';
$slides = $data['slides'] ?? [];
$subTitle = $data['sub_title'] ?? '';
$title = $data['title'] ?? '';
$content = $data['content'] ?? '';

// Determine layout class
$layoutClass = $mediaPosition === 'right' ? 'article-w-slider--reverse' : '';
?>

<section class="article-w-slider <?php echo esc_attr($layoutClass); ?>">
  <div class="article-w-slider__container">
    <div class="article-w-slider__grid">

      <!-- Media Column -->
      <div class="article-w-slider__media-col">
        <div class="article-w-slider__media-wrapper">
          <?php if (!empty($slides)) : ?>
            <div class="swiper article-w-slider__swiper">
              <div class="swiper-wrapper">
                <?php foreach ($slides as $image) : ?>
                  <div class="swiper-slide">
                    <img src="<?php echo esc_url($image['url']); ?>"
                      alt="<?php echo esc_attr($image['alt'] ?: $title); ?>"
                      class="article-w-slider__image"
                      loading="lazy">
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
          <?php else: ?>
            <div class="article-w-slider__placeholder"></div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Content Column -->
      <div class="article-w-slider__content-col">
        <div class="article-w-slider__content-inner">
          <?php if ($subTitle) : ?>
            <h4 class="article-w-slider__sub-title"
              data-gsap="slide-up"
              data-gsap-duration="0.8">
              <?php echo esc_html($subTitle); ?>
            </h4>
          <?php endif; ?>

          <h2 class="article-w-slider__title"
            data-gsap="slide-up"
            data-gsap-delay="0.1"
            data-gsap-duration="0.8">
            <?php echo esc_html($title); ?>
          </h2>

          <?php if ($content) : ?>
            <div class="article-w-slider__text"
              data-gsap="slide-up"
              data-gsap-delay="0.2"
              data-gsap-duration="0.8">
              <?php echo wp_kses_post($content); ?>
            </div>
          <?php endif; ?>
        </div>
      </div>

    </div>
  </div>
</section>