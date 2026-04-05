<?php

namespace App\Features\Product\Shared;

use App\Shared\Lang\DataTranslator;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * A helper service to provide shared logic for handling product attribute data,
 * including translations and custom display types.
 */
class ProductAttributeDataHelper
{
  private DataTranslator $dataTranslator;

  /**
   * Constructor. Injects dependencies from the DI container.
   *
   * @param DataTranslator $dataTranslator The data translation service.
   */
  public function __construct(DataTranslator $dataTranslator)
  {
    $this->dataTranslator = $dataTranslator;
  }

  /**
   * Internal helper to handle the translation lookup logic using DataTranslator.
   * Since DataTranslator expects suffix-based keys (key_en) and our storage uses array keys (en),
   * we transform the storage data on the fly to match DataTranslator's expectation.
   */
  private function getTranslationFromStorage(string $key, string $defaultValue, bool $isOption, int $termId = 0): string
  {
    // 1. Retrieve the raw translation array from DB
    // Structure is like: ['en' => 'Red', 'tr' => 'Kırmızı']
    $rawTranslations = $isOption ? get_option($key, []) : get_term_meta($termId, $key, true);

    if (!is_array($rawTranslations) || empty($rawTranslations)) {
      return $defaultValue;
    }

    // 2. Convert to DataTranslator compatible format
    // We create a virtual array: ['text' => $defaultValue, 'text_en' => 'Red', 'text_tr' => 'Kırmızı']
    $preparedData = ['text' => $defaultValue];
    foreach ($rawTranslations as $langCode => $value) {
      $preparedData['text_' . $langCode] = $value;
    }

    // 3. Use DataTranslator to pick the right one based on current language
    return $this->dataTranslator->getValue($preparedData, 'text');
  }

  /**
   * Get the custom display type for a product attribute.
   *
   * @param int $attributeId The ID of the product attribute.
   * @return string The display type ('button-color', 'button-text', 'button-image').
   */
  public function getAttributeDisplayType(int $attributeId): string
  {
    $optionKey = 'wc_attribute_type_' . $attributeId;
    $displayType = get_option($optionKey, 'button-text');
    $validTypes = apply_filters('ecommerce_core_valid_attribute_display_types', ['button-color', 'button-text', 'button-image']);

    $resolvedType = in_array($displayType, $validTypes) ? $displayType : 'button-text';

    return apply_filters('ecommerce_core_attribute_display_type', $resolvedType, $attributeId);
  }

  /**
   * Get the translated name for a product attribute for the current language.
   *
   * @param int $attributeId The ID of the product attribute.
   * @param string $defaultName The default name to return if no translation is found.
   * @return string The translated name or the default name.
   */
  public function getAttributeTranslation(int $attributeId, string $defaultName): string
  {
    $translated = $this->getTranslationFromStorage('wc_attribute_translation_' . $attributeId, $defaultName, true);

    return apply_filters('ecommerce_core_attribute_translation', $translated, $attributeId, $defaultName);
  }

  /**
   * Get the translated name for an attribute term for the current language.
   *
   * @param int $termId The ID of the term.
   * @param string $defaultName The default name to return if no translation is found.
   * @return string The translated name or the default name.
   */
  public function getTermTranslation(int $termId, string $defaultName): string
  {
    $translated = $this->getTranslationFromStorage('attribute_term_translations', $defaultName, false, $termId);

    return apply_filters('ecommerce_core_term_translation', $translated, $termId, $defaultName);
  }

  /**
   * Adds type-specific data (e.g., color hex code, image URL) to a term data array.
   *
   * @param array $termData The base term data array.
   * @param \WP_Term $term The term object.
   * @param string $displayType The attribute's display type.
   * @return array The enhanced term data array.
   */
  public function addTermTypeSpecificData(array $termData, \WP_Term $term, string $displayType): array
  {
    $termData['type'] = $displayType;
    switch ($displayType) {
      case 'button-color':
        $colorValue = $this->getTermColor($term->term_id);
        if ($colorValue) {
          $termData['button-color'] = $colorValue;
        }
        break;
      case 'button-text':
        $textValue = $termData['translated_name'] ?? $term->name;
        $termData['button-text'] = $textValue;
        break;
      case 'button-image':
        $imageData = $this->getTermImage($term->term_id);
        if ($imageData) {
          $termData['button-image'] = $imageData;
        }
        break;
    }

    // Allow themes to inject custom data for custom display types (e.g., 'dropdown', 'radio')
    return apply_filters('ecommerce_core_term_type_specific_data', $termData, $term, $displayType);
  }

  /**
   * Get the hex color value for a term from its metadata.
   *
   * @param int $termId The term ID.
   * @return string|null The hex color string or null.
   */
  public function getTermColor(int $termId): ?string
  {
    $termMeta = get_term_meta($termId, 'attribute_display_data', true);
    $color = is_array($termMeta) && !empty($termMeta['button-color']) ? $termMeta['button-color'] : null;

    return apply_filters('ecommerce_core_term_color_value', $color, $termId);
  }

  /**
   * Get the image data array for a term from its metadata.
   *
   * @param int $termId The term ID.
   * @return array|null The image data array or null.
   */
  public function getTermImage(int $termId): ?array
  {
    $termMeta = get_term_meta($termId, 'attribute_display_data', true);
    if (!is_array($termMeta) || empty($termMeta['image_id'])) {
      return apply_filters('ecommerce_core_term_image_data', null, $termId);
    }

    $imageId = absint($termMeta['image_id']);
    $imageData = [
      'id' => $imageId,
      'src' => wp_get_attachment_url($imageId),
      'thumbnail' => wp_get_attachment_thumb_url($imageId),
    ];

    return apply_filters('ecommerce_core_term_image_data', $imageData, $termId);
  }
}
