<?php

/**
 * Partial for displaying the main banner on posts and CPTs.
 * This partial has been refactored to use a BEM class structure.
 *
 * @var array $args The arguments passed to the partial.
 */

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

$data = $args['data'] ?? [];
$title = $data['title'] ?? 'Post Details';
$backgroundImageUrl = $data['backgroundImageUrl'] ?? '';
$breadcrumbs = $data['breadcrumbs'] ?? [];

$banner_style = $backgroundImageUrl ? 'style="background-image:url(' . esc_url($backgroundImageUrl) . ');"' : '';
?>
<!-- begin::Post Banner -->
<section class="post-banner" <?php echo $banner_style; ?>>
  <div class="post-banner__overlay"></div>
  <div class="post-banner__container">
    <div class="post-banner__content">
      <h1 class="post-banner__title"><?php echo esc_html($title); ?></h1>
      <?php if (!empty($breadcrumbs)) : ?>
        <nav class="post-banner__breadcrumbs" aria-label="Breadcrumb">
          <ol>
            <?php foreach ($breadcrumbs as $index => $crumb) : ?>
              <li>
                <?php if (!empty($crumb['url'])) : ?>
                  <a href="<?php echo esc_url($crumb['url']); ?>">
                    <?php if ($index === 0) : ?>
                      <i class="fas fa-home" aria-hidden="true"></i>
                    <?php endif; ?>
                    <?php echo esc_html($crumb['title']); ?>
                  </a>
                <?php else : ?>
                  <span aria-current="page"><?php echo esc_html($crumb['title']); ?></span>
                <?php endif; ?>
              </li>
            <?php endforeach; ?>
          </ol>
        </nav>
      <?php endif; ?>
    </div>
  </div>
</section>
<!-- end::Post Banner -->