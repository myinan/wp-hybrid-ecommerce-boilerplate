<?php

namespace App\Features\ProductTaxonomy\Attribute\AttributeTypes\Model;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Model for handling product attribute data operations
 */
class AttributeTypesModel
{
  /**
   * @var array Supported attribute types with their labels
   */
  private $attributeTypes = [
    'button-color' => 'Color Swatch',
    'button-text' => 'Button Text',
    'button-image' => 'Button Image'
  ];

  const ATTRIBUTE_TYPE_OPTION_PREFIX = 'wc_attribute_type_';
  const TERM_META_KEY = 'attribute_display_data';

  /**
   * Get all supported attribute types
   *
   * @return array Attribute types with labels
   */
  public function getAttributeTypes(): array
  {
    // FIX: Replaced dynamic THEME_NAME string with static plugin prefix
    return apply_filters('ecommerce_core_attribute_types', $this->attributeTypes);
  }

  /**
   * Check if attribute type is valid
   *
   * @param string $type The attribute type to check
   * @return bool Whether the type is valid
   */
  public function isValidAttributeType(string $type): bool
  {
    return array_key_exists($type, $this->getAttributeTypes());
  }

  /**
   * Get attribute type by ID
   *
   * @param int $attributeId Attribute ID
   * @return string Attribute type name
   */
  public function getAttributeType(int $attributeId): string
  {
    if (!$attributeId) {
      return 'button-text';
    }
    return get_option(self::ATTRIBUTE_TYPE_OPTION_PREFIX . $attributeId, 'button-text');
  }

  /**
   * Save attribute type
   *
   * @param int $attributeId Attribute ID
   * @param string $attributeType Type to save
   * @return bool Success status
   */
  public function saveAttributeType(int $attributeId, string $attributeType): bool
  {
    if (!$attributeId) {
      return false;
    }
    if (!$this->isValidAttributeType($attributeType)) {
      $attributeType = 'button-text';
    }
    return update_option(self::ATTRIBUTE_TYPE_OPTION_PREFIX . $attributeId, $attributeType);
  }

  /**
   * Get attribute term metadata
   *
   * @param int $termId Term ID
   * @return array Term metadata
   */
  public function getTermMeta(int $termId): array
  {
    if (!$termId) {
      return [];
    }
    $termMeta = get_term_meta($termId, self::TERM_META_KEY, true);
    return is_array($termMeta) ? $termMeta : [];
  }

  /**
   * Save term meta data
   *
   * @param int $termId Term ID
   * @param array $metaData Metadata to save
   * @return bool Success status
   */
  public function saveTermMeta(int $termId, array $metaData): bool
  {
    if (!$termId) {
      return false;
    }
    return update_term_meta($termId, self::TERM_META_KEY, $metaData);
  }

  /**
   * Get all product attribute taxonomies
   *
   * @return array WC_Product_Attribute objects
   */
  public function getAttributeTaxonomies(): array
  {
    if (!function_exists('wc_get_attribute_taxonomies')) {
      return [];
    }
    $taxonomies = wc_get_attribute_taxonomies();
    return is_array($taxonomies) ? $taxonomies : [];
  }

  /**
   * Get attribute ID from taxonomy name
   *
   * @param string $taxonomyName Taxonomy name
   * @return int Attribute ID
   */
  public function getAttributeIdFromTaxonomy(string $taxonomyName): int
  {
    if (!$taxonomyName || !function_exists('wc_attribute_taxonomy_id_by_name')) {
      return 0;
    }
    return wc_attribute_taxonomy_id_by_name(str_replace('pa_', '', $taxonomyName));
  }

  /**
   * Get attribute by ID
   *
   * @param int $attributeId Attribute ID
   * @return object|null Attribute object or null
   */
  public function getAttribute(int $attributeId)
  {
    if (!$attributeId || !function_exists('wc_get_attribute')) {
      return null;
    }
    return wc_get_attribute($attributeId);
  }

  /**
   * Get friendly attribute name/label from taxonomy name
   *
   * @param string $taxonomyName Taxonomy name (e.g., pa_color)
   * @return string Friendly attribute name (e.g., Color)
   */
  public function getAttributeFriendlyName(string $taxonomyName): string
  {
    if (!$taxonomyName || !function_exists('wc_attribute_label')) {
      return '';
    }
    $attributeLabel = wc_attribute_label($taxonomyName);
    if ($attributeLabel === $taxonomyName && strpos($taxonomyName, 'pa_') === 0) {
      $attributeLabel = ucwords(str_replace('-', ' ', substr($taxonomyName, 3)));
    }
    return $attributeLabel;
  }

  /**
   * Format attribute term display data
   *
   * @param \WP_Term $term Term object
   * @param array $termMeta Term metadata
   * @param string $attributeType Type of attribute
   * @return array Formatted display data
   */
  public function formatTermDisplayData(\WP_Term $term, array $termMeta, string $attributeType): array
  {
    if (!$term) {
      return [];
    }

    $displayData = [
      'type' => $attributeType,
      'name' => $term->name,
      'slug' => $term->slug
    ];

    switch ($attributeType) {
      case 'button-color':
        $displayData['color'] = $termMeta['color'] ?? '#CCCCCC';
        break;
      case 'button-image':
        $placeholder_url = function_exists('wc_placeholder_img_src') ? wc_placeholder_img_src() : '';
        $imageId = isset($termMeta['image_id']) ? absint($termMeta['image_id']) : 0;
        $displayData['image'] = [
          'id' => $imageId,
          'src' => $imageId ? wp_get_attachment_url($imageId) : $placeholder_url,
          'thumbnail' => $imageId ? wp_get_attachment_thumb_url($imageId) : $placeholder_url,
        ];
        break;
    }

    // FIX: Replaced dynamic THEME_NAME string with static plugin prefix
    return apply_filters('ecommerce_core_term_display_data', $displayData, $term, $termMeta, $attributeType);
  }
}
