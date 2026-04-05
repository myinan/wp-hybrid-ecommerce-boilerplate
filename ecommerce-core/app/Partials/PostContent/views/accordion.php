<?php

/**
 * Post Content Accordion Partial.
 * Renders an accordion section, refactored to BEM and powered by custom JS.
 *
 * @var array $args The arguments passed to the partial.
 */

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

$data = $args['data'] ?? [];
$items = $data['items'] ?? [];
$accordion_id = 'accordion_' . uniqid();

if (empty($items)) {
  return;
}

global $container;
$languageManager = $container->get('language_manager');
$currentLang = $languageManager->getCurrentLanguageCode();
$defaultLang = $languageManager->getDefaultLanguageCode();
?>
<!-- begin::Post Content Accordion -->
<div class="post-content-accordion" data-accordion-container>
  <?php foreach ($items as $index => $item) :
    $item_id = $accordion_id . '-item-' . $index;
    $is_first = ($index === 0);
    $item_title = ($currentLang !== $defaultLang && !empty($item['title_' . $currentLang])) ? $item['title_' . $currentLang] : ($item['title'] ?? '');
    $item_content = ($currentLang !== $defaultLang && !empty($item['content_' . $currentLang])) ? $item['content_' . $currentLang] : ($item['content'] ?? '');
  ?>
    <div class="post-content-accordion__item <?php echo $is_first ? 'is-active' : ''; ?>">
      <h3 class="post-content-accordion__header">
        <button
          class="post-content-accordion__button"
          aria-expanded="<?php echo $is_first ? 'true' : 'false'; ?>"
          aria-controls="<?php echo esc_attr($item_id); ?>"
          data-accordion-button>
          <span class="post-content-accordion__title"><?php echo esc_html($item_title); ?></span>
          <span class="post-content-accordion__toggle-icon"></span>
        </button>
      </h3>
      <div
        id="<?php echo esc_attr($item_id); ?>"
        class="post-content-accordion__panel"
        role="region"
        aria-labelledby="<?php echo esc_attr($item_id) . '_button'; ?>">
        <div class="post-content-accordion__body">
          <?php echo wp_kses_post($item_content); ?>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>
<!-- end::Post Content Accordion -->