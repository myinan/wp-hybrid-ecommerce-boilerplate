<?php

/**
 * View for Custom Promo Banner
 * $data is populated by PagePartialsDataProvider
 * $view is provided by the Core Plugin's rendering engine
 */

$title = $data['title'] ?? '';
$image = $data['image'] ?? null;
?>

<section class="theme-custom-promo">
  <?php if ($image && isset($image['url'])): ?>
    <img class="theme-custom-promo__bg" src="<?php echo esc_url($image['url']); ?>" alt="<?php echo esc_attr($image['alt']); ?>">
  <?php endif; ?>

  <div class="theme-custom-promo__content">
    <?php if ($title): ?>
      <h2 class="theme-custom-promo__title"><?php echo esc_html($title); ?></h2>
    <?php endif; ?>

    <!-- Use the $view object's t() method just like the core plugin! -->
    <button class="theme-custom-promo__btn">
      <?php echo esc_html($view->t('customPromo.shopNow')); ?>
    </button>
  </div>
</section>