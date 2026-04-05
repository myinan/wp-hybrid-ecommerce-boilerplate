<?php

namespace App\Features\Product\StoreApiExtensions\ProductVariationGallery\Admin;

use App\Features\Product\StoreApiExtensions\ProductVariationGallery\Model\VariationGalleryModel;
use App\Shared\Logger\LoggerInterface;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Admin functionality for product variation gallery.
 */
class VariationGalleryAdminService
{
  private VariationGalleryModel $model;
  private LoggerInterface $logger;

  /**
   * Constructor.
   *
   * @param VariationGalleryModel $model The data model for the variation gallery.
   */
  public function __construct(VariationGalleryModel $model, LoggerInterface $logger)
  {
    $this->model = $model;
    $this->logger = $logger;
  }

  public function enqueueAdminAssets($hook)
  {
    if (!$this->shouldEnqueueAssets($hook)) {
      return;
    }
    $this->enqueueMediaUploader();
    $this->enqueueCustomAssets();
  }

  private function shouldEnqueueAssets($hook): bool
  {
    if ($hook !== 'post.php' && $hook !== 'post-new.php') {
      return false;
    }
    $screen = get_current_screen();
    return $screen && $screen->post_type === 'product';
  }

  private function enqueueMediaUploader()
  {
    wp_enqueue_media();
  }

  private function enqueueCustomAssets()
  {
    $pluginUri = ECOMMERCE_CORE_URL;
    $assetsPath = 'app/Features/Product/StoreApiExtensions/ProductVariationGallery/Admin/assets/';

    wp_enqueue_style(
      'variation-gallery-admin',
      $pluginUri . $assetsPath . 'css/variations-extender-admin.css',
      [],
      '1.0.0'
    );
    wp_enqueue_script(
      'variation-gallery-admin',
      $pluginUri . $assetsPath . 'js/variationsExtenderAdmin.js',
      ['jquery', 'jquery-ui-sortable'],
      '1.0.0',
      true
    );
    wp_localize_script('variation-gallery-admin', 'variationsExtender', [
      'ajaxUrl' => admin_url('admin-ajax.php'),
      'nonce' => wp_create_nonce('variation-gallery'),
      'i18n' => [
        'addImages' => 'Add Images to Gallery',
        'removeImage' => 'Remove Image',
        'gallery' => 'Variation Gallery',
      ],
    ]);
  }

  /**
   * Save gallery data.
   * 
   * @param int $variationId The ID of the variation being saved.
   * @param int $i The loop index of the variation.
   */
  public function saveVariationGalleryData($variationId, $i)
  {
    // --- SECURITY & CONTEXT CHECK ---
    // 1. If the global POST variable for variations isn't set, we might be in a context
    //    where we shouldn't be touching the gallery (e.g. basic quick edit).
    if (!isset($_POST['variable_post_id'])) {
      return;
    }

    // 2. IMPORTANT: Check if our specific field exists in POST.
    // If 'variation_gallery' is missing entirely from $_POST, it means the form input
    // wasn't submitted (e.g. during a Bulk Edit operation).
    // In this case, we MUST NOT delete the existing meta. We simply exit.
    if (!isset($_POST['variation_gallery'])) {
      return;
    }

    // 3. Handle the specific variation index.
    // If the array key exists (even if empty string), it means the user saved the form
    // and we should update (or clear) the gallery.
    if (isset($_POST['variation_gallery'][$i])) {
      $galleryIdsString = wc_clean($_POST['variation_gallery'][$i]);
      $galleryIds = !empty($galleryIdsString)
        ? array_map('absint', explode(',', $galleryIdsString))
        : [];

      $this->model->saveVariationGallery($variationId, $galleryIds);
    }
    // If $_POST['variation_gallery'] exists but $i doesn't, it's an edge case
    // (e.g. mismatched indices). We do nothing to be safe.
  }

  public function getVariationGalleryHtml()
  {
    if (!check_ajax_referer('variation-gallery', 'nonce', false)) {
      $this->logger->warning('VariationGalleryAdminService: Invalid security token.', ['user' => get_current_user_id()]);
      wp_send_json_error(['message' => 'Invalid security token']);
    }

    $variationId = isset($_POST['variation_id']) ? absint($_POST['variation_id']) : 0;
    if (!$variationId || !$this->model->isValidVariation($variationId)) {
      $this->logger->warning('VariationGalleryAdminService: Invalid variation ID provided.', ['variation_id' => $variationId]);
      wp_send_json_error(['message' => 'Invalid variation ID']);
    }

    $galleryIds = $this->model->getVariationGallery($variationId);
    $html = '';
    if (!empty($galleryIds)) {
      foreach ($galleryIds as $attachmentId) {
        $image = wp_get_attachment_image_src($attachmentId, 'thumbnail');
        if ($image) {
          $html .= $this->generateImageHtml($attachmentId, $image[0]);
        }
      }
    }
    wp_send_json_success(['html' => $html, 'gallery_ids' => $galleryIds]);
  }

  private function generateImageHtml(int $attachmentId, string $imageUrl): string
  {
    return sprintf(
      '<div class="variation-gallery-image" data-id="%s"><img src="%s" /><a href="#" class="remove-variation-gallery-image"><span class="dashicons dashicons-no-alt"></span></a></div>',
      esc_attr($attachmentId),
      esc_url($imageUrl)
    );
  }

  public function loadVariationGalleryField($loop, $variationData, $variation)
  {
    $variationId = $variation->ID;
    $galleryIds = $this->model->getVariationGallery($variationId);
?>
    <div class="form-row form-row-full variation-gallery-wrapper">
      <h4>Variation Gallery</h4>
      <div class="variation-gallery-images">
        <?php
        if (!empty($galleryIds)) {
          foreach ($galleryIds as $attachmentId) {
            $image = wp_get_attachment_image_src($attachmentId, 'thumbnail');
            if ($image) {
              echo $this->generateImageHtml($attachmentId, $image[0]);
            }
          }
        }
        ?>
      </div>
      <!-- Use the loop index to map correctly to the save function -->
      <input type="hidden" name="variation_gallery[<?php echo esc_attr($loop); ?>]" value="<?php echo esc_attr(implode(',', $galleryIds)); ?>" class="variation-gallery-ids" />
      <button type="button" class="button add-variation-gallery-image" data-variation-id="<?php echo esc_attr($variationId); ?>">Add Images</button>
    </div>
<?php
  }
}
