<?php

/**
 * Post Content Video Partial.
 * Renders an oEmbed video, optionally behind a custom poster image (facade pattern).
 *
 * @var array $args The arguments passed to the partial.
 */

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

$data = $args['data'] ?? [];
$embedHtml = $data['embedHtml'] ?? '';
$poster = $data['posterImage'] ?? null;

if (empty($embedHtml)) {
  return;
}
?>

<!-- begin::Post Content Video -->
<div class="post-content-video" data-video-container>
  <div class="post-content-video__container">

    <?php if ($poster) : ?>
      <!-- Facade Mode: Show Poster + Play Button -->
      <!-- Added data-video-trigger for JS binding -->
      <div class="post-content-video__facade" data-video-trigger>
        <img
          src="<?php echo esc_url($poster['url']); ?>"
          alt="<?php echo esc_attr($poster['alt']); ?>"
          class="post-content-video__poster"
          loading="lazy">
        <button class="post-content-video__play-btn" aria-label="Play Video">
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" width="64" height="64">
            <path d="M8 5v14l11-7z" />
          </svg>
        </button>
      </div>

      <!-- Hidden Embed (Will be swapped in via JS) -->
      <template class="post-content-video__template">
        <div class="post-content-video__embed-wrapper">
          <?php echo $embedHtml; ?>
        </div>
      </template>

    <?php else : ?>
      <!-- No Poster: Just show the embed directly -->
      <div class="post-content-video__embed-wrapper">
        <?php echo $embedHtml; ?>
      </div>
    <?php endif; ?>

  </div>
</div>
<!-- end::Post Content Video -->