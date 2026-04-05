<?php

/**
 * Image with Content Partial
 *
 * @var \App\Core\View $view The View object.
 * @var array $args The arguments passed to the partial.
 */

if (!defined('ABSPATH')) exit;

$data = $args['data'] ?? [];
$image = $data['image'] ?? null;
$subTitle = $data['sub_title'] ?? '';
$title = $data['title'] ?? '';
$content = $data['content'] ?? '';
$button = $data['button'] ?? [];
$position = $data['image_position'] ?? 'left';

if (empty($image) || empty($title)) return;

global $container;
$assetManager = $container->get('asset_manager');

// Determine layout modifier class
$layoutClass = $position === 'right' ? 'img-w-content--reverse' : '';
?>

<section class="img-w-content <?php echo esc_attr($layoutClass); ?>">
  <div class="img-w-content__container">
    <div class="img-w-content__grid">

      <div class="img-w-content__image-col">
        <div class="img-w-content__image-wrapper">
          <img src="<?php echo esc_url($image['url']); ?>" alt="<?php echo esc_attr($image['alt'] ?: $title); ?>" class="img-w-content__image" loading="lazy">
        </div>
      </div>

      <div class="img-w-content__content-col">
        <div class="img-w-content__content-inner">
          <?php if ($subTitle) : ?>
            <h4 class="img-w-content__sub-title"
              data-gsap="slide-up"
              data-gsap-duration="0.8">
              <?php echo esc_html($subTitle); ?>
            </h4>
          <?php endif; ?>

          <h2 class="img-w-content__title"
            data-gsap="slide-up"
            data-gsap-delay="0.1"
            data-gsap-duration="0.8">
            <?php echo esc_html($title); ?>
          </h2>

          <?php if ($content) : ?>
            <p class="img-w-content__text"
              data-gsap="slide-up"
              data-gsap-delay="0.2"
              data-gsap-duration="0.8">
              <?php echo nl2br(esc_html($content)); ?>
            </p>
          <?php endif; ?>

          <?php if (!empty($button['url'])) : ?>
            <div class="img-w-content__actions"
              data-gsap="slide-up"
              data-gsap-delay="0.3"
              data-gsap-duration="0.8">
              <a href="<?php echo esc_url($button['url']); ?>"
                target="<?php echo esc_attr($button['target'] ?: '_self'); ?>"
                class="img-w-content__button">
                <?php echo esc_html($button['title'] ?: 'Shop Now'); ?>
                <?php echo $assetManager->getIcon('arrow-right'); ?>
              </a>
            </div>
          <?php endif; ?>
        </div>
      </div>

    </div>
  </div>
</section>