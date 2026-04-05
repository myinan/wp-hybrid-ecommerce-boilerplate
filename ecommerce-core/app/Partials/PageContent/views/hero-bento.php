<?php

/**
 * Hero Bento Partial
 * 
 * @var array $args The arguments passed to the partial.
 */

if (!defined('ABSPATH')) exit;

$data = $args['data'] ?? [];
$slides = $data['slides'] ?? [];
$bannerMiddle = $data['banner_middle'] ?? null;
$bannerTopRight = $data['banner_top_right'] ?? null;
$bannerBottomRight = $data['banner_bottom_right'] ?? null;

if (empty($slides) && !$bannerMiddle) return;
?>
<section class="hero-bento">
  <div class="hero-bento__container">
    <div class="hero-bento__grid">

      <!-- Area: Swiper (Left Large) -->
      <div class="hero-bento__swiper-area">
        <div class="swiper hero-bento__swiper">
          <div class="swiper-wrapper">
            <?php foreach ($slides as $slide) : ?>
              <div class="swiper-slide hero-bento__slide">
                <div class="hero-bento__media">
                  <?php if ($slide['image']): ?>
                    <img src="<?php echo esc_url($slide['image']['url']); ?>" alt="<?php echo esc_attr($slide['image']['alt']); ?>" class="hero-bento__image" loading="lazy">
                  <?php endif; ?>
                </div>
                <div class="hero-bento__overlay"></div>
                <div class="hero-bento__content hero-bento__content--top">
                  <?php if ($slide['sub_title']) : ?><span class="hero-bento__subtitle"><?php echo esc_html($slide['sub_title']); ?></span><?php endif; ?>
                  <?php if ($slide['title']) : ?><h2 class="hero-bento__title"><?php echo nl2br(esc_html($slide['title'])); ?></h2><?php endif; ?>
                  <?php if ($slide['description']) : ?><p class="hero-bento__desc"><?php echo esc_html($slide['description']); ?></p><?php endif; ?>

                  <?php if ($slide['button']) : ?>
                    <a href="<?php echo esc_url($slide['button']['url']); ?>" target="<?php echo esc_attr($slide['button']['target'] ?: '_self'); ?>" class="hero-bento__button">
                      <?php echo esc_html($slide['button']['title']); ?>
                    </a>
                  <?php endif; ?>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
          <div class="swiper-pagination"></div>
        </div>
      </div>

      <!-- Area: Middle Banner -->
      <?php if ($bannerMiddle) :
        $mLink = $bannerMiddle['link'];
      ?>
        <a href="<?php echo esc_url($mLink['url'] ?? '#'); ?>" class="hero-bento__banner hero-bento__banner--middle">
          <div class="hero-bento__media">
            <?php if ($bannerMiddle['image']): ?>
              <img src="<?php echo esc_url($bannerMiddle['image']['url']); ?>" alt="<?php echo esc_attr($bannerMiddle['image']['alt']); ?>" class="hero-bento__image" loading="lazy">
            <?php endif; ?>
          </div>
          <div class="hero-bento__overlay"></div>
          <div class="hero-bento__content hero-bento__content--top">
            <?php if ($bannerMiddle['sub_title']) : ?><span class="hero-bento__subtitle"><?php echo esc_html($bannerMiddle['sub_title']); ?></span><?php endif; ?>
            <?php if ($bannerMiddle['title']) : ?><h3 class="hero-bento__title hero-bento__title--sm"><?php echo nl2br(esc_html($bannerMiddle['title'])); ?></h3><?php endif; ?>
            <?php if ($mLink && !empty($mLink['title'])) : ?>
              <span class="hero-bento__button hero-bento__button--sm"><?php echo esc_html($mLink['title']); ?></span>
            <?php endif; ?>
          </div>
        </a>
      <?php endif; ?>

      <!-- Area: Top Right Banner -->
      <?php if ($bannerTopRight) :
        $trLink = $bannerTopRight['link'];
      ?>
        <a href="<?php echo esc_url($trLink['url'] ?? '#'); ?>" class="hero-bento__banner hero-bento__banner--top-right">
          <div class="hero-bento__media">
            <?php if ($bannerTopRight['image']): ?>
              <img src="<?php echo esc_url($bannerTopRight['image']['url']); ?>" alt="<?php echo esc_attr($bannerTopRight['image']['alt']); ?>" class="hero-bento__image" loading="lazy">
            <?php endif; ?>
          </div>
          <div class="hero-bento__overlay"></div>
          <div class="hero-bento__content hero-bento__content--bottom">
            <?php if ($bannerTopRight['sub_title']) : ?><span class="hero-bento__subtitle"><?php echo esc_html($bannerTopRight['sub_title']); ?></span><?php endif; ?>
            <?php if ($bannerTopRight['title']) : ?><h3 class="hero-bento__title hero-bento__title--xs"><?php echo nl2br(esc_html($bannerTopRight['title'])); ?></h3><?php endif; ?>
            <?php if ($bannerTopRight['price_text']) : ?><span class="hero-bento__price"><?php echo esc_html($bannerTopRight['price_text']); ?></span><?php endif; ?>
          </div>
        </a>
      <?php endif; ?>

      <!-- Area: Bottom Right Banner -->
      <?php if ($bannerBottomRight) :
        $brLink = $bannerBottomRight['link'];
      ?>
        <a href="<?php echo esc_url($brLink['url'] ?? '#'); ?>" class="hero-bento__banner hero-bento__banner--bottom-right">
          <div class="hero-bento__media">
            <?php if ($bannerBottomRight['image']): ?>
              <img src="<?php echo esc_url($bannerBottomRight['image']['url']); ?>" alt="<?php echo esc_attr($bannerBottomRight['image']['alt']); ?>" class="hero-bento__image" loading="lazy">
            <?php endif; ?>
          </div>
          <div class="hero-bento__overlay"></div>
          <div class="hero-bento__content hero-bento__content--bottom">
            <?php if ($bannerBottomRight['sub_title']) : ?><span class="hero-bento__subtitle"><?php echo esc_html($bannerBottomRight['sub_title']); ?></span><?php endif; ?>
            <?php if ($bannerBottomRight['title']) : ?><h3 class="hero-bento__title hero-bento__title--xs"><?php echo nl2br(esc_html($bannerBottomRight['title'])); ?></h3><?php endif; ?>
            <?php if ($bannerBottomRight['price_text']) : ?><span class="hero-bento__price"><?php echo esc_html($bannerBottomRight['price_text']); ?></span><?php endif; ?>
          </div>
        </a>
      <?php endif; ?>

    </div>
  </div>
</section>