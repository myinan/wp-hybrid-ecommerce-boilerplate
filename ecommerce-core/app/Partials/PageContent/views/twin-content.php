<?php

/**
 * Twin Content Partial
 * Renders two side-by-side images filling the full width of the viewport.
 * 
 * @var array $args The arguments passed to the partial.
 */

if (!defined('ABSPATH')) exit;

$data = $args['data'] ?? [];

// Keys updated to match PagePartialsDataProvider output ('left' and 'right')
$items = [
  'left'  => $data['left'] ?? [],
  'right' => $data['right'] ?? []
];
?>

<section class="twin-content">
  <div class="twin-content__container">
    <div class="twin-content__grid">
      <?php foreach ($items as $side => $item) :
        // Logic: Only render if both image and link exist in the group
        if (empty($item['image']) || empty($item['link'])) continue;
      ?>
        <div class="twin-content__item"
          data-gsap="fade"
          data-gsap-duration="1"
          data-gsap-delay="<?php echo $side === 'right' ? '0.2' : '0'; ?>">

          <div class="twin-content__image-wrapper">
            <img src="<?php echo esc_url($item['image']['url']); ?>"
              alt="<?php echo esc_attr($item['image']['alt'] ?: $item['link']['title']); ?>"
              class="twin-content__image"
              loading="lazy">
            <div class="twin-content__overlay"></div>
          </div>

          <a href="<?php echo esc_url($item['link']['url']); ?>"
            target="<?php echo esc_attr($item['link']['target'] ?: '_self'); ?>"
            class="twin-content__link">
            <?php echo esc_html($item['link']['title']); ?>
          </a>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>