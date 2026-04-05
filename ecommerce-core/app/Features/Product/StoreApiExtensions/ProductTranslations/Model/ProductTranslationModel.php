<?php

namespace App\Features\Product\StoreApiExtensions\ProductTranslations\Model;

use App\Shared\Lang\DataTranslator;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Handles retrieving and managing product translation data.
 * This class is instantiated by the ServiceContainer.
 */
class ProductTranslationModel
{
  private DataTranslator $dataTranslator;

  /**
   * The constructor now accepts DataTranslator.
   */
  public function __construct(DataTranslator $dataTranslator)
  {
    $this->dataTranslator = $dataTranslator;
  }

  /**
   * Get translations for a product for the current language context.
   * Note: The $lang parameter is kept for interface compatibility but 
   * DataTranslator handles the resolution based on global context.
   *
   * @param int $productId The product ID
   * @param string $lang The language code (legacy/context check)
   * @return array The translated fields
   */
  public function getTranslations(int $productId, string $lang): array
  {
    if (!function_exists('get_field') || !$productId) {
      return [];
    }

    // Use DataTranslator to fetch the values. It automatically handles 
    // the "_en" suffix logic based on the current language.
    $translations = [
      'name'              => $this->dataTranslator->getField('name', $productId),
      'short_description' => $this->dataTranslator->getField('short_description', $productId),
      'description'       => $this->dataTranslator->getField('description', $productId),
    ];

    $translations = array_filter($translations, fn($value) => !empty($value));

    // Append-Only Filter: Allow clients to add translated custom fields (e.g. 'warranty_text')
    return apply_filters('ecommerce_core_product_translations_array', $translations, $productId, $lang);
  }
}
