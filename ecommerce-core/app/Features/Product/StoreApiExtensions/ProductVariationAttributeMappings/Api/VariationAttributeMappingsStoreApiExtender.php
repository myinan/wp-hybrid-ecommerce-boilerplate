<?php

namespace App\Features\Product\StoreApiExtensions\ProductVariationAttributeMappings\Api;

use App\Shared\Api\WCStoreApi\StoreApiExtenderBase;
use App\Features\Product\Shared\ProductAttributeDataHelper;
use Automattic\WooCommerce\StoreApi\Schemas\V1\ProductSchema;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Extends WooCommerce Store API with variation to attribute mapping data.
 */
class VariationAttributeMappingsStoreApiExtender extends StoreApiExtenderBase
{
  /**
   * @var ProductAttributeDataHelper
   */
  private ProductAttributeDataHelper $attributeHelper;

  /**
   * Constructor.
   *
   * @param ProductAttributeDataHelper $attributeHelper The helper service for attribute data.
   */
  public function __construct(ProductAttributeDataHelper $attributeHelper)
  {
    parent::__construct('variation_attribute_mappings');
    $this->attributeHelper = $attributeHelper;

    // Master Kill-Switch
    if (apply_filters('ecommerce_core_enable_variation_attribute_mappings_extender', true)) {
      if (class_exists(ProductSchema::class)) {
        $this->registerEndpoint(ProductSchema::IDENTIFIER);
      }
    }
  }

  /**
   * Registers variation to attribute mappings into product response endpoint.
   *
   * @param object $product Current product
   * @return array
   */
  public function extendProductData($product): array
  {
    if (!class_exists('WooCommerce') || !($product instanceof \WC_Product)) {
      return ['items' => []];
    }

    if (!is_object($product) || !$product->is_type('variable')) {
      return ['items' => []];
    }

    $children_ids = $product->get_children();

    if (empty($children_ids)) {
      return ['items' => apply_filters('ecommerce_core_variation_attribute_mappings_data', [], $product)];
    }

    $variationMappings = [];

    foreach ($children_ids as $id) {
      // Load the variation object directly
      $variation = wc_get_product($id);

      // Skip if for some reason it didn't load or isn't a variation
      if (!$variation || !$variation->is_type('variation')) {
        continue;
      }

      $variationAttributes = $variation->get_attributes();

      $variationMappings[] = [
        'id' => $variation->get_id(),
        'attributes' => $this->getEnrichedAttributesForVariation($variation, $product),
      ];
    }

    // Append-Only Filter: Modify the final mappings array before sending
    $variationMappings = apply_filters('ecommerce_core_variation_attribute_mappings_data', $variationMappings, $product);

    return ['items' => $variationMappings];
  }

  /**
   * Get enriched attributes data for a single variation.
   *
   * @param \WC_Product_Variation $variation The variation object.
   * @param \WC_Product_Variable $parentProduct The parent product object.
   * @return array Enriched attributes data for the variation.
   */
  private function getEnrichedAttributesForVariation($variation, $parentProduct): array
  {
    $attributesData = [];
    $variationAttributes = $variation->get_variation_attributes();
    $parentAttributes = $parentProduct->get_attributes();

    foreach ($variationAttributes as $attributeName => $termSlug) {
      $cleanAttributeName = str_replace('attribute_', '', $attributeName);
      if (!isset($parentAttributes[$cleanAttributeName])) continue;

      $parentAttribute = $parentAttributes[$cleanAttributeName];
      if (!$parentAttribute->is_taxonomy()) continue;

      $taxonomy = $parentAttribute->get_name();
      $attributeId = wc_attribute_taxonomy_id_by_name(str_replace('pa_', '', $taxonomy));
      if (!$attributeId) continue;

      $attributeData = wc_get_attribute($attributeId);
      if (!$attributeData) continue;

      $displayType = $this->attributeHelper->getAttributeDisplayType($attributeId);

      // If termSlug is empty, it means "Any". We currently skip mapping "Any"
      // because the frontend logic expects strict matching. 
      if (empty($termSlug)) continue;

      $term = get_term_by('slug', $termSlug, $taxonomy);
      if (!$term || is_wp_error($term)) continue;

      $termData = ['id' => $term->term_id, 'name' => $term->name];
      $translatedTermName = $this->attributeHelper->getTermTranslation($term->term_id, $term->name);
      if ($translatedTermName !== $term->name) {
        $termData['translated_name'] = $translatedTermName;
      }
      $termData['slug'] = $term->slug;
      $termData = $this->attributeHelper->addTermTypeSpecificData($termData, $term, $displayType);

      $attributeNameTranslated = $this->attributeHelper->getAttributeTranslation($attributeId, $attributeData->name);
      $attributeEntry = ['id' => $attributeId, 'name' => $attributeData->name];
      if ($attributeNameTranslated !== $attributeData->name) {
        $attributeEntry['translated_name'] = $attributeNameTranslated;
      }
      $attributeEntry['value'] = $termSlug;
      $attributeEntry['taxonomy'] = $taxonomy;
      $attributeEntry['has_variations'] = (bool) $parentAttribute->get_variation();
      $attributeEntry['display_type'] = $displayType;
      $attributeEntry['term'] = $termData;

      $attributesData[] = $attributeEntry;
    }

    // Filter: Modify mapping data for a single specific variation
    return apply_filters('ecommerce_core_single_variation_attribute_mapping', $attributesData, $variation, $parentProduct);
  }

  /**
   * Registers product schema.
   *
   * @return array
   */
  public function extendProductSchema(): array
  {
    $schema = [
      'items' => [
        'description' => 'Varyasyon ID\'lerini nitelik kombinasyonlarına eşleyen veri.',
        'type' => 'array',
        'readonly' => true,
        'items' => [
          'type' => 'object',
          'properties' => [
            'id' => ['description' => 'Varyasyon ID', 'type' => 'integer'],
            'attributes' => [
              'description' => 'Bu varyasyonu tanımlayan zenginleştirilmiş özellikler.',
              'type' => 'array',
              'items' => [
                'type' => 'object',
                'properties' => [
                  'id' => ['description' => 'Özellik ID', 'type' => 'integer'],
                  'name' => ['description' => 'Özellik adı (varsayılan dil)', 'type' => 'string'],
                  'translated_name' => ['description' => 'Özellik adı (geçerli dile çevrilmiş)', 'type' => 'string'],
                  'value' => ['description' => 'Seçili özellik terimi slug\'ı', 'type' => 'string'],
                  'taxonomy' => ['description' => 'Özellik taksonomi adı', 'type' => 'string'],
                  'has_variations' => ['description' => 'Özellik varyasyon için kullanılıyor mu', 'type' => 'boolean'],
                  'display_type' => ['description' => 'Özellik gösterim tipi', 'type' => 'string', 'enum' => ['color', 'button-text', 'button-image']],
                  'term' => [
                    'description' => 'Bu varyasyon için seçili özellik teriminin zenginleştirilmiş verisi',
                    'type' => 'object',
                    'properties' => [
                      'id' => ['description' => 'Terim ID', 'type' => 'integer'],
                      'name' => ['description' => 'Terim adı (varsayılan dil)', 'type' => 'string'],
                      'translated_name' => ['description' => 'Terim adı (geçerli dile çevrilmiş)', 'type' => 'string'],
                      'slug' => ['description' => 'Terim slug\'ı', 'type' => 'string'],
                      'type' => ['description' => 'Terim gösterim tipi (özellikten miras)', 'type' => 'string', 'enum' => ['color', 'button-text', 'button-image']],
                      'color' => ['description' => 'Renk tipi için renk değeri', 'type' => 'string'],
                      'button-text' => ['description' => 'Button-text tipi için metin değeri', 'type' => 'string'],
                      'button-image' => [
                        'description' => 'Button-image tipi için görsel verisi',
                        'type' => 'object',
                        'properties' => [
                          'id' => ['description' => 'Görsel ID', 'type' => 'integer'],
                          'src' => ['description' => 'Görsel URL', 'type' => 'string'],
                          'thumbnail' => ['description' => 'Görsel küçük boyutlu URL', 'type' => 'string'],
                        ],
                      ],
                    ],
                  ],
                ],
              ],
            ],
          ],
        ],
      ],
    ];

    return apply_filters('ecommerce_core_variation_attribute_mappings_schema', $schema);
  }
}
