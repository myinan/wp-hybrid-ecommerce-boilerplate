<?php

/**
 * Image With Features Partial for Post Content.
 * Renders a two-column layout with an image and feature list, refactored to BEM.
 *
 * @var array $args The arguments passed to the partial.
 */

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

global $container;
$assetManager = $container->get('asset_manager');

$data = $args['data'] ?? [];
$title = $data['title'] ?? '';
$paragraph = $data['paragraph'] ?? '';
$image = $data['image'] ?? null;
$features = $data['features'] ?? [];

// Only render if we have at least one feature with a title.
if (empty($features['feature_1']['title'])) {
  return;
}
?>
<!-- begin::Post Content Image with Features -->
<div class="post-content-image-features">
  <?php if ($title || $paragraph) : ?>
    <div class="post-content-image-features__header">
      <?php if ($title) : ?>
        <h4 class="post-content-image-features__title"><?php echo esc_html($title); ?></h4>
      <?php endif; ?>
      <?php if ($paragraph) : ?>
        <div class="post-content-image-features__paragraph">
          <?php echo wp_kses_post($paragraph); ?>
        </div>
      <?php endif; ?>
    </div>
  <?php endif; ?>

  <div class="post-content-image-features__container">
    <?php if ($image) : ?>
      <div class="post-content-image-features__image-wrapper">
        <img src="<?php echo esc_url($image['url']); ?>" alt="<?php echo esc_attr($image['alt']); ?>" class="post-content-image-features__image">
      </div>
    <?php endif; ?>

    <div class="post-content-image-features__features-list">
      <?php foreach ($features as $feature) : ?>
        <?php if (!empty($feature['title'])) : ?>
          <div class="post-content-image-features__feature-item">
            <div class="post-content-image-features__feature-icon">
              <?php echo $assetManager->getIcon('check', 'icon--stroke-thick'); ?>
            </div>
            <div class="post-content-image-features__feature-text">
              <h6 class="post-content-image-features__feature-title"><?php echo esc_html($feature['title']); ?></h6>
              <p class="post-content-image-features__feature-description"><?php echo esc_html($feature['text']); ?></p>
            </div>
          </div>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>
  </div>
</div>
<!-- end::Post Content Image with Features -->