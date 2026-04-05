<?php

/**
 * Marquee Partial
 * Renders an infinite scrolling text list with icons.
 *
 * @var \App\Core\View $view The View object.
 * @var array $args The arguments passed to the partial.
 */

if (!defined('ABSPATH')) exit;

$data = $args['data'] ?? [];
$items = $data['items'] ?? [];

if (empty($items)) return;

global $container;
$assetManager = $container->get('asset_manager');

$marqueeList = array_merge($items, $items, $items, $items);

// Prepare inline styles for dynamic colors
$styleAttr = sprintf(
  'style="--marquee-bg: %s; --marquee-color: %s;"',
  esc_attr($data['background_color']),
  esc_attr($data['text_color'])
);
?>

<section class="marquee" <?php echo $styleAttr; ?>>
  <div class="marquee__wrapper">
    <div class="marquee__content">
      <?php foreach ($marqueeList as $item) : ?>
        <div class="marquee__item">
          <span class="marquee__icon">
            <?php echo $assetManager->getIcon('bolt-outlined'); ?>
          </span>
          <span class="marquee__text"><?php echo esc_html($item['text']); ?></span>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>