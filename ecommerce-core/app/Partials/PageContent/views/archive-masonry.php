<?php

/**
 * Archive Masonry Partial
 *
 * Renders posts in a masonry-style layout for an archive page, including pagination.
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
// The data provider gives a 'posts' key, but we'll rename it to 'projects' for clarity
$projects = $data['projects'] ?? $data['posts'] ?? [];
$paginationHtml = $data['pagination_html'] ?? '';
$buttonText = 'View Details'; // Generic fallback

// Use a specific button text if available
if (!empty($projects[0]['button_text'])) {
  $buttonText = $projects[0]['button_text'];
}

?>
<!-- begin::Archive Masonry Section -->
<section class="archive-masonry">
  <div class="archive-masonry__container">
    <?php if (!empty($projects)) : ?>
      <!-- Added data-masonry-grid attribute -->
      <div class="archive-masonry__layout" data-masonry-grid>
        <?php foreach ($projects as $projectItem) : ?>
          <a href="<?php echo esc_url($projectItem['permalink']); ?>" class="archive-masonry-item">
            <div class="archive-masonry-item__content-wrapper"> <!-- Added wrapper for height calc -->
              <div class="archive-masonry-item__image-wrapper">
                <?php if (!empty($projectItem['thumbnail_url'])) : ?>
                  <img src="<?php echo esc_url($projectItem['thumbnail_url']); ?>" alt="<?php echo esc_attr($projectItem['title']); ?>" class="archive-masonry-item__image" loading="lazy">
                <?php else : ?>
                  <div class="archive-masonry-item__image-placeholder"></div>
                <?php endif; ?>
              </div>
              <div class="archive-masonry-item__content">
                <h3 class="archive-masonry-item__title"><?php echo esc_html($projectItem['title']); ?></h3>
                <p class="archive-masonry-item__excerpt"><?php echo esc_html($projectItem['excerpt']); ?></p>
                <span class="archive-masonry-item__button">
                  <?php echo esc_html($buttonText); ?> <?php echo $assetManager->getIcon('arrow-right'); ?>
                </span>
              </div>
            </div>
          </a>
        <?php endforeach; ?>
      </div>

      <?php if ($paginationHtml) : ?>
        <div class="archive-masonry__pagination">
          <?php echo $paginationHtml; ?>
        </div>
      <?php endif; ?>
    <?php else : ?>
      <div class="archive-masonry__empty-state" style="text-align: center; padding: 3rem 0;">
        <p><?php echo esc_html($view->t('archiveList.noItemsFound')); ?></p>
      </div>
    <?php endif; ?>
  </div>
</section>
<!-- end::Archive Masonry Section -->