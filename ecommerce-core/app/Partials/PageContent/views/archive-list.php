<?php

/**
 * Archive List Partial
 *
 * Renders a list of posts or CPTs for an archive page, including a section title,
 * a grid of items, and pagination.
 *
 * @var \App\Core\View $view The View object, passed from the parent template.
 * @var array $args The arguments passed to the partial. It expects a 'data' key with a specific structure.
 */

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

global $container;
$view = $args['view'];
$assetManager = $container->get('asset_manager');

$data = $args['data'] ?? [];
$sectionTitle = $data['title'] ?? '';
$posts = $data['posts'] ?? [];
$paginationHtml = $data['pagination_html'] ?? '';

// Determine button text with fallback hierarchy:
// 1. Explicit top-level key 'view_details_text'
// 2. Data from the first post item (standard behavior for getPostTypeArchiveData)
// 3. Generic default
$buttonText = $data['view_details_text'] ?? '';

if (empty($buttonText) && !empty($posts[0]['button_text'])) {
  $buttonText = $posts[0]['button_text'];
}

if (empty($buttonText)) {
  $buttonText = 'View Details';
}

?>
<!-- begin::Archive List Section -->
<section class="archive-list">
  <div class="archive-list__container">

    <?php if (!empty($posts)) : ?>
      <?php if ($sectionTitle) : ?>
        <div class="archive-list__header">
          <h2 class="archive-list__title"><?php echo wp_kses_post($sectionTitle); ?></h2>
        </div>
      <?php endif; ?>

      <div class="archive-list__grid">
        <?php foreach ($posts as $postItem) :
          // Allow individual item override, fallback to calculated global
          $itemButtonText = $postItem['button_text'] ?? $buttonText;
        ?>
          <a href="<?php echo esc_url($postItem['permalink']); ?>" class="archive-item">
            <div class="archive-item__image-wrapper">
              <?php if (!empty($postItem['thumbnail_url'])) : ?>
                <img src="<?php echo esc_url($postItem['thumbnail_url']); ?>" alt="<?php echo esc_attr($postItem['title']); ?>" class="archive-item__image" loading="lazy">
              <?php else : ?>
                <div class="archive-item__image-placeholder"></div>
              <?php endif; ?>
            </div>
            <div class="archive-item__content">
              <h3 class="archive-item__title"><?php echo esc_html($postItem['title']); ?></h3>
              <p class="archive-item__excerpt"><?php echo esc_html($postItem['excerpt']); ?></p>
              <span class="archive-item__button">
                <?php echo esc_html($itemButtonText); ?> <?php echo $assetManager->getIcon('arrow-right'); ?>
              </span>
            </div>
          </a>
        <?php endforeach; ?>
      </div>

      <?php if ($paginationHtml) : ?>
        <div class="archive-list__pagination">
          <?php echo $paginationHtml; ?>
        </div>
      <?php endif; ?>
    <?php else : ?>
      <div class="archive-list__empty-state" style="text-align: center; padding: 4rem 0;">
        <p><?php echo esc_html($view->t('archiveList.noItemsFound')); ?></p>
      </div>
    <?php endif; ?>

  </div>
</section>
<!-- end::Archive List Section -->