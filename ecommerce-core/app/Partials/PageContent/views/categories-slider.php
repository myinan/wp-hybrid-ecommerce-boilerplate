<?php

/**
 * Categories Slider Partial
 * @var array $args The arguments passed to the partial.
 */

if (!defined('ABSPATH')) exit;

$data = $args['data'] ?? [];
$items = $data['items'] ?? [];

if (empty($items)) return;
?>

<section class="categories-slider"
  data-gsap="slide-up"
  data-gsap-duration="1">
  <div class="categories-slider__container">

    <div class="swiper categories-slider__swiper">
      <div class="swiper-wrapper">
        <?php foreach ($items as $item) : ?>
          <div class="swiper-slide">
            <a href="<?php echo esc_url($item['link']); ?>" class="categories-slider__item">
              <div class="categories-slider__image-wrapper">
                <img src="<?php echo esc_url($item['image']); ?>" alt="<?php echo esc_attr($item['name']); ?>" class="categories-slider__image" loading="lazy">
              </div>
              <h3 class="categories-slider__item-name"><?php echo esc_html($item['name']); ?></h3>
            </a>
          </div>
        <?php endforeach; ?>
      </div>

      <div class="swiper-pagination"></div>
    </div>

  </div>
</section>