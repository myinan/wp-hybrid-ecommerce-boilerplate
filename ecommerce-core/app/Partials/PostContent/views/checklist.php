<?php

/**
 * Post Content Checklist Partial.
 * Renders a titled section with a two-column checklist, refactored to BEM.
 *
 * @var array $args The arguments passed to the partial.
 */

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

$data = $args['data'] ?? [];
$title = $data['title'] ?? '';
$paragraph = $data['paragraph'] ?? '';
$items = $data['items'] ?? [];

if (empty($items)) {
  return;
}

global $container;
$languageManager = $container->get('language_manager');
$assetManager = $container->get('asset_manager');
$currentLang = $languageManager->getCurrentLanguageCode();
$defaultLang = $languageManager->getDefaultLanguageCode();
?>
<!-- begin::Post Content Checklist -->
<div class="post-content-checklist">
  <?php if ($title || $paragraph) : ?>
    <div class="post-content-checklist__header">
      <?php if ($title) : ?>
        <h4 class="post-content-checklist__title"><?php echo esc_html($title); ?></h4>
      <?php endif; ?>
      <?php if ($paragraph) : ?>
        <div class="post-content-checklist__paragraph">
          <?php echo wp_kses_post($paragraph); ?>
        </div>
      <?php endif; ?>
    </div>
  <?php endif; ?>

  <div class="post-content-checklist__grid">
    <?php
    $half = ceil(count($items) / 2);
    $columns = array_chunk($items, $half);
    ?>
    <?php foreach ($columns as $column_items) : ?>
      <div class="post-content-checklist__column">
        <ul class="post-content-checklist__list">
          <?php foreach ($column_items as $item) :
            $item_text = ($currentLang !== $defaultLang && !empty($item['item_text_' . $currentLang])) ? $item['item_text_' . $currentLang] : ($item['item_text'] ?? '');
          ?>
            <li class="post-content-checklist__item">
              <?php echo $assetManager->getIcon('check', 'post-content-checklist__icon'); ?>
              <span class="post-content-checklist__text"><?php echo esc_html($item_text); ?></span>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endforeach; ?>
  </div>
</div>
<!-- end::Post Content Checklist -->