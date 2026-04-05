<?php

/**
 * Our Blog Partial
 * Renders a section with a title and a grid of recent blog posts.
 * @var \App\Core\View $view The View object.
 * @var array $args The arguments passed to the partial.
 */

if (!defined('ABSPATH')) {
  exit;
}

$data = $args['data'] ?? [];
$sub_title = $data['sub_title'] ?? '';
$title = $data['title'] ?? '';
$button = $data['button'] ?? [];
$posts = $data['posts'] ?? [];
$read_more_text = $data['read_more_text'] ?? 'Read More';

// Do not render if there are no posts.
if (empty($posts)) {
  return;
}
?>
<!-- begin::Our Blog -->
<section class="our-blog">
  <div class="our-blog__container">
    <div class="our-blog__header">
      <?php if ($sub_title) : ?>
        <h3 class="our-blog__sub-title"><?php echo esc_html($sub_title); ?></h3>
      <?php endif; ?>
      <?php if ($title) : ?>
        <h2 class="our-blog__title"><?php echo esc_html($title); ?></h2>
      <?php endif; ?>
      <?php if (!empty($button) && !empty($button['title']) && !empty($button['url'])) : ?>
        <a href="<?php echo esc_url($button['url']); ?>"
          target="<?php echo esc_attr($button['target'] ?: '_self'); ?>"
          class="our-blog__button">
          <?php echo esc_html($button['title']); ?>
        </a>
      <?php endif; ?>
    </div>

    <div class="our-blog__grid">
      <?php foreach ($posts as $post_item) : ?>
        <a href="<?php echo esc_url($post_item['permalink']); ?>" class="post-card">
          <div class="post-card__image-wrapper">
            <img src="<?php echo esc_url($post_item['thumbnail_url']); ?>" alt="<?php echo esc_attr($post_item['title']); ?>" class="post-card__image" loading="lazy">
          </div>
          <div class="post-card__content">
            <p class="post-card__meta"><?php echo esc_html($post_item['date']); ?></p>
            <h4 class="post-card__title"><?php echo esc_html($post_item['title']); ?></h4>
            <?php if (!empty($post_item['excerpt'])) : ?>
              <p class="post-card__excerpt"><?php echo esc_html($post_item['excerpt']); ?></p>
            <?php endif; ?>
            <span class="post-card__link">
              <?php echo esc_html($read_more_text); ?> <i class="fas fa-arrow-right"></i>
            </span>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<!-- end::Our Blog -->