<?php

/**
 * Archive Grid Partial
 *
 * Renders a grid of posts or CPTs for an archive page, including pagination.
 *
 * @var \App\Core\View $view The View object.
 * @var array $args The arguments passed to the partial, expecting a 'data' key.
 */

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

global $container;
$view = $args['view'];
$assetManager = $container->get('asset_manager');

$data = $args['data'] ?? [];
$posts = $data['posts'] ?? [];
$paginationHtml = $data['pagination_html'] ?? '';
$buttonText = 'View Details'; // Generic fallback

// Use a specific button text if available from the data provider
if (!empty($data['posts'][0]['button_text'])) {
  $buttonText = $data['posts'][0]['button_text'];
}

?>
<!-- begin::Archive Grid Section -->
<section class="archive-grid">
  <div class="archive-grid__container">
    <?php if (!empty($posts)) : ?>
      <div class="archive-grid__layout">
        <?php foreach ($posts as $postItem) : ?>
          <a href="<?php echo esc_url($postItem['permalink']); ?>" class="archive-grid-item">
            <div class="archive-grid-item__image-wrapper">
              <?php if (!empty($postItem['thumbnail_url'])) : ?>
                <img src="<?php echo esc_url($postItem['thumbnail_url']); ?>" alt="<?php echo esc_attr($postItem['title']); ?>" class="archive-grid-item__image" loading="lazy">
              <?php else : ?>
                <div class="archive-grid-item__image-placeholder"></div>
              <?php endif; ?>
            </div>
            <div class="archive-grid-item__content">
              <h3 class="archive-grid-item__title"><?php echo esc_html($postItem['title']); ?></h3>
              <p class="archive-grid-item__excerpt"><?php echo esc_html($postItem['excerpt']); ?></p>
              <span class="archive-grid-item__button">
                <?php echo esc_html($buttonText); ?> <?php echo $assetManager->getIcon('arrow-right'); ?>
              </span>
            </div>
          </a>
        <?php endforeach; ?>
      </div>

      <?php if ($paginationHtml) : ?>
        <div class="archive-grid__pagination">
          <?php echo $paginationHtml; ?>
        </div>
      <?php endif; ?>
    <?php else : ?>
      <div class="archive-grid__empty-state" style="text-align: center; padding: 3rem 0;">
        <p><?php echo esc_html($view->t('archiveList.noItemsFound')); ?></p>
      </div>
    <?php endif; ?>
  </div>
</section>
<!-- end::Archive Grid Section -->