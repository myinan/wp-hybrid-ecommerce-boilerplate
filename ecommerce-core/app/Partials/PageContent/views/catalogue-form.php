<?php

/**
 * Catalogue Form Partial
 * 
 * @var \App\Core\View $view The View object.
 * @var array $args The arguments passed to the partial.
 */

if (!defined('ABSPATH')) exit;

$data = $args['data'] ?? [];
$image = $data['image'] ?? null;

// Only render if image is present (it's marked required in ACF but safe to check)
if (empty($image)) return;
?>

<section class="catalogue-form">
  <div class="catalogue-form__container">
    <div class="catalogue-form__grid">

      <!-- Left Column: Image (Desktop Only) -->
      <div class="catalogue-form__image-col">
        <div class="catalogue-form__image-wrapper">
          <img
            src="<?php echo esc_url($image['url']); ?>"
            alt="<?php echo esc_attr($image['alt']); ?>"
            class="catalogue-form__image"
            loading="lazy">
        </div>
      </div>

      <!-- Right Column: Form (React) -->
      <div class="catalogue-form__content-col">
        <div id="catalogue-form-root" data-hydrate-component="CatalogueForm" style="height: 100%;">
          <!-- React renders directly here -->
        </div>
      </div>

    </div>
  </div>
</section>