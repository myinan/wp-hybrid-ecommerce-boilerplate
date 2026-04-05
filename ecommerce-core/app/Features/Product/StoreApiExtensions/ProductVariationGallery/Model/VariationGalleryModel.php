<?php

namespace App\Features\Product\StoreApiExtensions\ProductVariationGallery\Model;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Model for handling product variation gallery data.
 */
class VariationGalleryModel
{
  const VARIATION_GALLERY_META_KEY = '_variation_gallery';

  public function getVariationGallery(int $variationId): array
  {
    if (!$variationId) {
      return [];
    }

    $gallery = get_post_meta($variationId, self::VARIATION_GALLERY_META_KEY, true);
    $galleryIds = is_array($gallery) ? array_filter(array_map('absint', $gallery)) : [];

    // Filter: Allows programmatic injection/manipulation of gallery IDs (e.g. from an ERP sync)
    return apply_filters('ecommerce_core_variation_gallery_ids', $galleryIds, $variationId);
  }

  public function saveVariationGallery(int $variationId, array $galleryIds): bool
  {
    if (!$variationId) {
      return false;
    }
    // Sanitize and filter the array to ensure only positive integers are stored.
    $galleryIds = array_filter(array_map('absint', $galleryIds));
    return update_post_meta($variationId, self::VARIATION_GALLERY_META_KEY, $galleryIds);
  }

  public function formatGalleryData(int $variationId): array
  {
    $galleryIds = $this->getVariationGallery($variationId);
    $galleryData = [];

    if (!empty($galleryIds)) {
      foreach ($galleryIds as $attachmentId) {
        $attachment = wp_get_attachment_image_src($attachmentId, 'full');
        $thumbnail = wp_get_attachment_image_src($attachmentId, 'thumbnail');

        if ($attachment) {
          $galleryData[] = [
            'id' => $attachmentId,
            'src' => $attachment[0],
            'name' => get_the_title($attachmentId),
            'alt' => get_post_meta($attachmentId, '_wp_attachment_image_alt', true),
            'thumbnail' => $thumbnail ? $thumbnail[0] : $attachment[0],
            'srcset' => wp_get_attachment_image_srcset($attachmentId, 'full') ?: '',
            'sizes' => wp_get_attachment_image_sizes($attachmentId, 'full') ?: '',
          ];
        }
      }
    }

    // Filter: Allow themes to append data (like custom image sizes) to the formatted gallery item
    return apply_filters('ecommerce_core_formatted_variation_gallery_data', $galleryData, $variationId);
  }

  public function isValidVariation(int $variationId): bool
  {
    $variation = wc_get_product($variationId);
    return $variation && $variation->is_type('variation');
  }
}
