<?php

/**
 * Our Services Partial
 */

if (!defined('ABSPATH')) {
  exit;
}

$data = $args['data'] ?? [];
$sub_title = $data['sub_title'] ?? '';
$title = $data['title'] ?? '';
$button_link = $data['button_link'] ?? [];
$service_items = $data['service_items'] ?? [];

if (empty($service_items)) {
  return;
}
?>
<!-- begin::Our Services -->
<section class="our-services">
  <div class="our-services__container">
    <div class="our-services__header">
      <div class="our-services__headings">
        <?php if ($sub_title) : ?>
          <h3 class="our-services__sub-title"><?php echo esc_html($sub_title); ?></h3>
        <?php endif; ?>
        <?php if ($title) : ?>
          <h2 class="our-services__title"><?php echo esc_html($title); ?></h2>
        <?php endif; ?>
      </div>
      <div class="our-services__action">
        <?php if (!empty($button_link) && !empty($button_link['title'])) : ?>
          <a href="<?php echo esc_url($button_link['url']); ?>"
            target="<?php echo esc_attr($button_link['target'] ?: '_self'); ?>"
            class="our-services__button">
            <?php echo esc_html($button_link['title']); ?>
          </a>
        <?php endif; ?>
      </div>
    </div>

    <div class="our-services__grid">
      <?php foreach ($service_items as $item) : ?>
        <?php
        $item_title = $item['title'] ?? '';
        $item_description = $item['description'] ?? '';
        $item_image = $item['image'] ?? null;
        $link_url = $item['link']['url'] ?? '#';
        $link_title = $item['link']['title'] ?? 'View Details';
        $link_target = $item['link']['target'] ?? '_self';
        ?>
        <div class="service-card">
          <div class="service-card__flipper">
            <!-- Front of the Card -->
            <div class="service-card__front">
              <div class="service-card__content">
                <h4 class="service-card__title"><?php echo esc_html($item_title); ?></h4>
                <p class="service-card__description"><?php echo esc_html($item_description); ?></p>
                <a href="<?php echo esc_url($link_url); ?>" target="<?php echo esc_attr($link_target); ?>" class="service-card__link">
                  <?php echo esc_html($link_title); ?> <i class="fas fa-arrow-right"></i>
                </a>
              </div>
            </div>
            <!-- Back of the Card -->
            <div class="service-card__back">
              <?php if ($item_image) : ?>
                <img src="<?php echo esc_url($item_image['url']); ?>" alt="<?php echo esc_attr($item_image['alt']); ?>" class="service-card__image" loading="lazy">
                <div class="service-card__overlay"></div>
              <?php endif; ?>
              <div class="service-card__content service-card__content--back">
                <h4 class="service-card__title"><?php echo esc_html($item_title); ?></h4>
                <a href="<?php echo esc_url($link_url); ?>" target="<?php echo esc_attr($link_target); ?>" class="service-card__link">
                  <?php echo esc_html($link_title); ?> <i class="fas fa-arrow-right"></i>
                </a>
              </div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<!-- end::Our Services -->