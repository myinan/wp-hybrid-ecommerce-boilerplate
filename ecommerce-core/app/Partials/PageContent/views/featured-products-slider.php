<?php

/**
 * Featured Products Slider Partial
 * Renders static title/subtitle via PHP, Hydrates Tabs/Grid via React.
 */

if (!defined('ABSPATH')) exit;

$data = $args['data'] ?? [];
$title = $data['title'] ?? '';
$sub_title = $data['sub_title'] ?? '';
?>

<section class="featured-products-slider">
  <div class="fps-container">
    <div class="fps-header">
      <?php if ($sub_title) : ?>
        <h4 class="fps-subtitle"><?php echo esc_html($sub_title); ?></h4>
      <?php endif; ?>

      <?php if ($title) : ?>
        <h2 class="fps-title"><?php echo esc_html($title); ?></h2>
      <?php endif; ?>
    </div>

    <div data-hydrate-component="FeaturedProductsSlider">
      <!-- Loading State for React Area -->
      <div class="featured-products-slider__loading" style="min-height: 400px; display: flex; justify-content: center; align-items: center;">
        <div class="loader-spinner"></div>
      </div>
    </div>
  </div>
</section>