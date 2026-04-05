<?php

/**
 * Archive Showcase Partial
 *
 * Renders a showcase-style layout for archive items with hover-to-play video support.
 */

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

global $container;
$view = $args['view'];

$data = $args['data'] ?? [];
$posts = $data['posts'] ?? [];
$paginationHtml = $data['pagination_html'] ?? '';
$buttonText = 'View Details';

if (!empty($data['posts'][0]['button_text'])) {
  $buttonText = $data['posts'][0]['button_text'];
}

// --- DEV: Duplicate items to 7 for testing ---
if (!empty($posts)) {
  $originalPosts = $posts;
  while (count($posts) < 7) {
    // Merge original items until we have enough
    $posts = array_merge($posts, $originalPosts);
  }
  // Trim to exactly 7 items
  $posts = array_slice($posts, 0, 7);
}
// ---------------------------------------------

?>
<!-- begin::Archive Showcase Section -->
<section class="archive-showcase">
  <div class="archive-showcase__container">

    <?php if (!empty($posts)) : ?>
      <div class="archive-showcase__list">
        <?php foreach ($posts as $item) :
          $hasVideo = !empty($item['video_embed']);
          $videoAttr = $hasVideo ? 'data-video-hover' : '';
        ?>
          <article class="archive-showcase-item" <?php echo $videoAttr; ?>>

            <div class="archive-showcase-item__media-wrapper">
              <a href="<?php echo esc_url($item['permalink']); ?>" class="archive-showcase-item__link-wrapper">

                <!-- Poster / Thumbnail (Always Visible Initially) -->
                <?php if (!empty($item['video_poster']) || !empty($item['thumbnail_url'])) :
                  $displayImg = !empty($item['video_poster']) ? $item['video_poster'] : $item['thumbnail_url'];
                ?>
                  <img src="<?php echo esc_url($displayImg); ?>"
                    alt="<?php echo esc_attr($item['title']); ?>"
                    class="archive-showcase-item__image"
                    loading="lazy">
                <?php else: ?>
                  <div class="archive-showcase-item__placeholder"></div>
                <?php endif; ?>

                <!-- Hidden Video Template (Injected on Hover) -->
                <?php if ($hasVideo) : ?>
                  <div class="archive-showcase-item__video-container"></div>
                  <template class="archive-showcase-item__video-template">
                    <?php echo $item['video_embed']; ?>
                  </template>
                  <div class="archive-showcase-item__play-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" width="48" height="48">
                      <path d="M8 5v14l11-7z" />
                    </svg>
                  </div>
                <?php endif; ?>

              </a>
            </div>

            <div class="archive-showcase-item__content">
              <h2 class="archive-showcase-item__title">
                <a href="<?php echo esc_url($item['permalink']); ?>"><?php echo esc_html($item['title']); ?></a>
              </h2>
              <div class="archive-showcase-item__excerpt">
                <?php echo esc_html($item['excerpt']); ?>
              </div>
              <a href="<?php echo esc_url($item['permalink']); ?>" class="archive-showcase-item__button">
                <?php echo esc_html($buttonText); ?>
              </a>
            </div>

          </article>
        <?php endforeach; ?>
      </div>

      <?php if ($paginationHtml) : ?>
        <div class="archive-showcase__pagination">
          <?php echo $paginationHtml; ?>
        </div>
      <?php endif; ?>
    <?php else : ?>
      <div class="archive-showcase__empty-state" style="text-align: center; padding: 5rem 1.5rem;">
        <p><?php echo esc_html($view->t('archiveList.noItemsFound')); ?></p>
      </div>
    <?php endif; ?>

  </div>
</section>
<!-- end::Archive Showcase Section -->