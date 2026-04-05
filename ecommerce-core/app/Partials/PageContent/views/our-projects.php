<?php

/**
 * Our Projects Partial
 * Renders a section with a title and a grid of selected projects.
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
$projects = $data['projects'] ?? [];

// Do not render if there are no projects.
if (empty($projects)) {
  return;
}
?>
<!-- begin::Our Projects -->
<section class="our-projects">
  <div class="our-projects__container">
    <div class="our-projects__header">
      <?php if ($sub_title) : ?>
        <h3 class="our-projects__sub-title"><?php echo esc_html($sub_title); ?></h3>
      <?php endif; ?>
      <?php if ($title) : ?>
        <h2 class="our-projects__title"><?php echo esc_html($title); ?></h2>
      <?php endif; ?>
      <?php if (!empty($button) && !empty($button['title']) && !empty($button['url'])) : ?>
        <a href="<?php echo esc_url($button['url']); ?>"
          target="<?php echo esc_attr($button['target'] ?: '_self'); ?>"
          class="our-projects__button">
          <?php echo esc_html($button['title']); ?>
        </a>
      <?php endif; ?>
    </div>

    <div class="our-projects__grid">
      <?php foreach ($projects as $project_item) : ?>
        <a href="<?php echo esc_url($project_item['permalink']); ?>" class="project-card">
          <div class="project-card__image-wrapper">
            <img src="<?php echo esc_url($project_item['thumbnail_url']); ?>" alt="<?php echo esc_attr($project_item['title']); ?>" class="project-card__image" loading="lazy">
          </div>
          <div class="project-card__content">
            <h4 class="project-card__title"><?php echo esc_html($project_item['title']); ?></h4>
            <p class="project-card__excerpt"><?php echo esc_html($project_item['excerpt']); ?></p>
            <span class="project-card__link">
              <?php echo esc_html($project_item['read_more_text']); ?> <i class="fas fa-arrow-right"></i>
            </span>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<!-- end::Our Projects -->