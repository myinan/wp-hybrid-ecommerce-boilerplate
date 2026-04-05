<?php

namespace App\Features\ProductTaxonomy\Attribute\AttributeTypes\Admin;

use App\Features\ProductTaxonomy\Attribute\AttributeTypes\Model\AttributeTypesModel;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Services for handling product attribute display and logic in admin
 */
class AttributeTypesAdminService
{
  private $model;

  public function __construct(AttributeTypesModel $model)
  {
    $this->model = $model;
  }

  public function enqueueAdminAssets($hook)
  {
    if (!$this->shouldEnqueueAssets($hook)) {
      return;
    }
    $this->enqueueColorPicker();
    $this->enqueueMediaUploader();
    $this->enqueueCustomAssets();
  }

  private function shouldEnqueueAssets($hook): bool
  {
    $validHooks = ['product_page_product_attributes', 'edit-tags.php', 'term.php'];
    if (!in_array($hook, $validHooks)) {
      return false;
    }
    $screen = get_current_screen();
    if (!$screen) {
      return false;
    }
    return strpos($screen->taxonomy, 'pa_') === 0 || $hook === 'product_page_product_attributes';
  }

  private function enqueueColorPicker()
  {
    wp_enqueue_style('wp-color-picker');
    wp_enqueue_script('wp-color-picker');
  }

  private function enqueueMediaUploader()
  {
    wp_enqueue_media();
  }

  private function enqueueCustomAssets()
  {
    $pluginUri = ECOMMERCE_CORE_URL;
    $assetsPath = 'app/Features/ProductTaxonomy/Attribute/AttributeTypes/Admin/assets/';
    wp_enqueue_style('attribute-types-admin', $pluginUri . $assetsPath . 'css/attributes-extender-admin.css', [], '1.0.0');
    wp_enqueue_script('attribute-types-admin', $pluginUri . $assetsPath . 'js/attributesExtenderAdmin.js', ['jquery', 'wp-color-picker'], '1.0.0', true);
  }

  public function renderAddAttributeTypeField()
  {
    $attributeTypes = $this->model->getAttributeTypes();
    $this->renderAttributeTypeFieldHtml($attributeTypes, 'button-text');

    // Action: Allow themes to append fields to the 'Add New Attribute' form
    do_action('ecommerce_core_after_add_attribute_type_fields');
  }

  private function renderAttributeTypeFieldHtml(array $attributeTypes, string $selectedType = 'button-text')
  {
?>
    <div class="form-field">
      <label for="attribute_type">Display Type</label>
      <select name="attribute_type" id="attribute_type">
        <?php foreach ($attributeTypes as $key => $label) : ?>
          <option value="<?php echo esc_attr($key); ?>" <?php selected($selectedType, $key); ?>><?php echo esc_html($label); ?></option>
        <?php endforeach; ?>
      </select>
      <p class="description">Determines how this attribute is displayed on the product page</p>
    </div>
  <?php
  }

  public function renderEditAttributeTypeField()
  {
    $attributeId = isset($_GET['edit']) ? absint($_GET['edit']) : 0;
    $attributeType = $this->model->getAttributeType($attributeId);
    $attributeTypes = $this->model->getAttributeTypes();
    $this->renderEditAttributeTypeFieldHtml($attributeTypes, $attributeType);

    // Action: Allow themes to append fields to the 'Edit Attribute' form
    do_action('ecommerce_core_after_edit_attribute_type_fields', $attributeId, $attributeType);
  }

  private function renderEditAttributeTypeFieldHtml(array $attributeTypes, string $selectedType)
  {
  ?>
    <tr class="form-field">
      <th scope="row" valign="top"><label for="attribute_type">Display Type</label></th>
      <td>
        <select name="attribute_type" id="attribute_type">
          <?php foreach ($attributeTypes as $key => $label) : ?>
            <option value="<?php echo esc_attr($key); ?>" <?php selected($selectedType, $key); ?>><?php echo esc_html($label); ?></option>
          <?php endforeach; ?>
        </select>
        <p class="description">Determines how this attribute is displayed on the product page</p>
      </td>
    </tr>
  <?php
  }

  public function handleAttributeTypeSave(int $attributeId)
  {
    $attributeType = isset($_POST['attribute_type']) ? sanitize_text_field($_POST['attribute_type']) : 'button-text';
    $this->model->saveAttributeType($attributeId, $attributeType);

    // Action: Allow themes to save their custom fields
    do_action('ecommerce_core_save_custom_attribute_fields', $attributeId);
  }

  public function renderAddTermFields(string $taxonomy)
  {
    $attributeId = $this->model->getAttributeIdFromTaxonomy($taxonomy);
    $attributeType = $this->model->getAttributeType($attributeId);
    $this->renderTypeSpecificTermFields($attributeType);

    do_action('ecommerce_core_after_add_term_type_fields', $taxonomy, $attributeType);
  }

  public function renderEditTermFields(\WP_Term $term, string $taxonomy)
  {
    $attributeId = $this->model->getAttributeIdFromTaxonomy($taxonomy);
    $attributeType = $this->model->getAttributeType($attributeId);
    $termMeta = $this->model->getTermMeta($term->term_id);
    $this->renderTypeSpecificTermEditFields($attributeType, $termMeta);

    do_action('ecommerce_core_after_edit_term_type_fields', $term, $taxonomy, $attributeType, $termMeta);
  }

  private function renderTypeSpecificTermFields(string $attributeType)
  {
    if ($attributeType === 'button-color') {
      $this->renderColorTermField();
    } elseif ($attributeType === 'button-image') {
      $this->renderImageTermField();
    }
  }

  private function renderColorTermField()
  {
  ?>
    <div class="form-field">
      <label for="term_meta_button_color">Color</label>
      <input type="text" name="term_meta[button-color]" id="term_meta_button_color" value="" class="color-picker" />
      <p class="description">Choose a color for this term</p>
    </div>
  <?php
  }

  private function renderImageTermField()
  {
    $placeholder_url = function_exists('wc_placeholder_img_src') ? wc_placeholder_img_src() : '';
  ?>
    <div class="form-field">
      <label for="term_meta_image">Image</label>
      <div class="image-preview-wrapper">
        <img src="<?php echo esc_url($placeholder_url); ?>" class="image-preview" style="max-width: 100px; max-height: 100px;" />
      </div>
      <input type="hidden" name="term_meta[image_id]" id="term_meta_image_id" value="" />
      <button type="button" class="upload_image_button button">Upload/Choose Image</button>
      <button type="button" class="remove_image_button button" style="display:none">Remove Image</button>
    </div>
  <?php
  }

  private function renderTypeSpecificTermEditFields(string $attributeType, array $termMeta)
  {
    if ($attributeType === 'button-color') {
      $this->renderColorTermEditField($termMeta);
    } elseif ($attributeType === 'button-image') {
      $this->renderImageTermEditField($termMeta);
    }
  }

  private function renderColorTermEditField(array $termMeta)
  {
    $color = $termMeta['button-color'] ?? '';
  ?>
    <tr class="form-field">
      <th scope="row" valign="top"><label for="term_meta_button_color">Color</label></th>
      <td>
        <input type="text" name="term_meta[button-color]" id="term_meta_button_color" value="<?php echo esc_attr($color); ?>" class="color-picker" />
        <p class="description">Choose a color for this term</p>
      </td>
    </tr>
  <?php
  }

  private function renderImageTermEditField(array $termMeta)
  {
    $placeholder_url = function_exists('wc_placeholder_img_src') ? wc_placeholder_img_src() : '';
    $imageId = $termMeta['image_id'] ?? '';
    $imageUrl = $imageId ? wp_get_attachment_thumb_url($imageId) : $placeholder_url;
  ?>
    <tr class="form-field">
      <th scope="row" valign="top"><label for="term_meta_image">Image</label></th>
      <td>
        <div class="image-preview-wrapper">
          <img src="<?php echo esc_url($imageUrl); ?>" class="image-preview" style="max-width: 100px; max-height: 100px;" />
        </div>
        <input type="hidden" name="term_meta[image_id]" id="term_meta_image_id" value="<?php echo esc_attr($imageId); ?>" />
        <button type="button" class="upload_image_button button">Upload/Choose Image</button>
        <button type="button" class="remove_image_button button" <?php echo $imageId ? '' : 'style="display:none"'; ?>>Remove Image</button>
      </td>
    </tr>
<?php
  }

  public function handleTermMetaSave(int $termId, int $ttId, string $taxonomy)
  {
    if (strpos($taxonomy, 'pa_') !== 0 || !isset($_POST['term_meta']) || !is_array($_POST['term_meta'])) {
      return;
    }

    $existingMeta = $this->model->getTermMeta($termId);
    $postedMeta = $_POST['term_meta'];
    $attributeId = $this->model->getAttributeIdFromTaxonomy($taxonomy);
    $attributeType = $this->model->getAttributeType($attributeId);

    $updatedMeta = $this->sanitizeTermMeta($existingMeta, $postedMeta, $attributeType);

    // Filter: Allow themes to sanitize their custom term meta data before saving
    $updatedMeta = apply_filters('ecommerce_core_sanitize_term_meta', $updatedMeta, $postedMeta, $attributeType, $termId);

    $this->model->saveTermMeta($termId, $updatedMeta);
  }

  private function sanitizeTermMeta(array $existingMeta, array $postedMeta, string $attributeType): array
  {
    $newMeta = $existingMeta;

    switch ($attributeType) {
      case 'button-color':
        if (isset($postedMeta['button-color'])) {
          $newMeta['button-color'] = sanitize_hex_color($postedMeta['button-color']);
        }
        unset($newMeta['image_id']);
        break;
      case 'button-image':
        if (isset($postedMeta['image_id'])) {
          $newMeta['image_id'] = absint($postedMeta['image_id']);
        }
        unset($newMeta['button-color']);
        break;
      default:
        unset($newMeta['button-color'], $newMeta['image_id']);
        break;
    }
    return array_filter($newMeta, fn($value) => !empty($value) || is_numeric($value));
  }

  public function addAttributeTermColumns(array $columns): array
  {
    $newColumns = [];
    foreach ($columns as $key => $value) {
      $newColumns[$key] = $value;
      if ($key === 'name') {
        $newColumns['preview'] = 'Preview';
      }
    }
    if (!isset($newColumns['preview'])) {
      $newColumns['preview'] = 'Preview';
    }
    return $newColumns;
  }

  public function renderAttributeTermColumn(string $content, string $columnName, int $termId): string
  {
    if ($columnName !== 'preview') {
      return $content;
    }

    $term = get_term($termId);
    if (!$term || is_wp_error($term) || strpos($term->taxonomy, 'pa_') !== 0) {
      return '';
    }

    $attributeId = $this->model->getAttributeIdFromTaxonomy($term->taxonomy);
    $attributeType = $this->model->getAttributeType($attributeId);
    $termMeta = $this->model->getTermMeta($termId);

    $html = $this->getPreviewContentByType($attributeType, $termMeta, $term);

    // Filter: Allow themes to render previews for custom attribute types
    return apply_filters('ecommerce_core_render_attribute_term_preview', $html, $attributeType, $termMeta, $term);
  }

  private function getPreviewContentByType(string $attributeType, array $termMeta, \WP_Term $term): string
  {
    switch ($attributeType) {
      case 'button-color':
        $color = $termMeta['button-color'] ?? '#CCCCCC';
        return '<span class="color-preview" style="background-color:' . esc_attr($color) . '" title="' . esc_attr($color) . '"></span>';
      case 'button-image':
        $placeholder_url = function_exists('wc_placeholder_img_src') ? wc_placeholder_img_src() : '';
        $imageId = $termMeta['image_id'] ?? 0;
        $imageUrl = $imageId ? wp_get_attachment_thumb_url($imageId) : $placeholder_url;
        return '<img src="' . esc_url($imageUrl) . '" alt="' . esc_attr($term->name) . '" class="image-preview-small" width="40" height="40" />';
      case 'button-text':
        return '<span class="button-text-preview">' . esc_html($term->name) . '</span>';
      default:
        return '';
    }
  }
}
