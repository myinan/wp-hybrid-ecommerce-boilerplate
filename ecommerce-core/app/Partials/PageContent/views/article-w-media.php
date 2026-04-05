<?php

/**
 * Article With Media Partial
 *
 * @var \App\Core\View $view The View object.
 * @var array $args The arguments passed to the partial.
 */

if (!defined('ABSPATH')) exit;

$data = $args['data'] ?? [];
$mediaPosition = $data['media_position'] ?? 'left';
$mediaType = $data['media_type'] ?? 'image';
$image = $data['image'] ?? null;
$videoFile = $data['video_file'] ?? null;
$subTitle = $data['sub_title'] ?? '';
$title = $data['title'] ?? '';
$content = $data['content'] ?? '';

// Basic validation: Must have a title to render
if (empty($title)) return;

// Determine layout class
$layoutClass = $mediaPosition === 'right' ? 'article-w-media--reverse' : '';
?>

<section class="article-w-media <?php echo esc_attr($layoutClass); ?>">
  <div class="article-w-media__container">
    <div class="article-w-media__grid">

      <!-- Media Column -->
      <div class="article-w-media__media-col">
        <div class="article-w-media__media-wrapper">
          <?php if ($mediaType === 'video' && !empty($videoFile)) : ?>
            <div class="article-w-media__video">
              <video autoplay loop muted playsinline>
                <source src="<?php echo esc_url($videoFile['url']); ?>" type="<?php echo esc_attr($videoFile['mime_type']); ?>">
              </video>
            </div>
          <?php elseif (!empty($image)) : ?>
            <img src="<?php echo esc_url($image['url']); ?>"
              alt="<?php echo esc_attr($image['alt'] ?: $title); ?>"
              class="article-w-media__image"
              loading="lazy">
          <?php else: ?>
            <!-- Fallback if image type selected but missing -->
            <div class="article-w-media__placeholder"></div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Content Column -->
      <div class="article-w-media__content-col">
        <div class="article-w-media__content-inner">
          <?php if ($subTitle) : ?>
            <h4 class="article-w-media__sub-title"
              data-gsap="slide-up"
              data-gsap-duration="0.8">
              <?php echo esc_html($subTitle); ?>
            </h4>
          <?php endif; ?>

          <h2 class="article-w-media__title"
            data-gsap="slide-up"
            data-gsap-delay="0.1"
            data-gsap-duration="0.8">
            <?php echo esc_html($title); ?>
          </h2>

          <?php if ($content) : ?>
            <div class="article-w-media__text"
              data-gsap="slide-up"
              data-gsap-delay="0.2"
              data-gsap-duration="0.8">
              <?php echo wp_kses_post($content); // WYSIWYG content 
              ?>
            </div>
          <?php endif; ?>
        </div>
      </div>

    </div>
  </div>
</section>