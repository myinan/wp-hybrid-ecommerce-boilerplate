<?php

namespace App\Features\Product\StoreApiExtensions\ProductEnrichedAttributes\Api;

use App\Shared\Api\WCStoreApi\StoreApiExtenderBase;
use App\Features\Product\Shared\ProductAttributeDataHelper;
use App\Shared\Logger\LoggerInterface;
use Automattic\WooCommerce\StoreApi\Schemas\V1\ProductSchema;
use Automattic\WooCommerce\StoreApi\Schemas\V1\CartItemSchema;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Extends WooCommerce Store API with enriched attribute data.
 */
class EnrichedAttributesStoreApiExtender extends StoreApiExtenderBase
{
  /**
   * @var ProductAttributeDataHelper
   */
  private ProductAttributeDataHelper $attributeHelper;
  private LoggerInterface $logger;

  /**
   * Constructor.
   *
   * @param ProductAttributeDataHelper $attributeHelper The helper service for attribute data.
   */
  public function __construct(ProductAttributeDataHelper $attributeHelper, LoggerInterface $logger)
  {
    parent::__construct('enriched_attributes');
    $this->attributeHelper = $attributeHelper;
    $this->logger = $logger;

    // Master Kill-Switch
    if (apply_filters('ecommerce_core_enable_enriched_attributes_extender', true)) {
      if (class_exists(ProductSchema::class)) {
        $this->registerEndpoint(ProductSchema::IDENTIFIER);
      }
      if (class_exists(CartItemSchema::class)) {
        $this->registerEndpoint(CartItemSchema::IDENTIFIER);
      }
    }
  }

  /**
   * Registers enriched attribute data into product response endpoint.
   *
   * @param object $product Current product
   * @return array
   */
  public function extendProductData($product): array
  {
    if (!class_exists('WooCommerce') || !($product instanceof \WC_Product)) {
      return ['attributes' => []];
    }

    if (!is_object($product) || !method_exists($product, 'get_id') || $product->is_type('variation')) {
      return ['attributes' => []];
    }

    $attributesData = [];
    $attributes = $product->get_attributes();

    if (empty($attributes)) {
      return ['attributes' => apply_filters('ecommerce_core_product_enriched_attributes_data', [], $product)];
    }

    // Sort attributes by position (The order of the Attribute Groups themselves)
    uasort($attributes, function ($a, $b) {
      return $a->get_position() <=> $b->get_position();
    });

    foreach ($attributes as $attributeObj) {
      if (!$attributeObj->is_taxonomy()) {
        continue;
      }

      $taxonomy = $attributeObj->get_name();
      $attributeId = wc_attribute_taxonomy_id_by_name(str_replace('pa_', '', $taxonomy));

      if (!$attributeId) {
        $this->logger->warning('EnrichedAttributes: Attribute taxonomy found on product but ID look up failed.', [
          'product_id' => $product->get_id(),
          'taxonomy' => $taxonomy
        ]);
        continue;
      }

      $attributeData = wc_get_attribute($attributeId);
      if (!$attributeData) continue;

      $displayType = $this->attributeHelper->getAttributeDisplayType($attributeId);

      // --- CHANGE START: Enforce 'menu_order' sorting ---
      $terms = wc_get_product_terms($product->get_id(), $taxonomy, [
        'fields'  => 'all',
        'orderby' => 'menu_order', // Respects the drag-and-drop order from 'Configure Terms'
        'order'   => 'ASC'
      ]);
      // --- CHANGE END ---

      if (is_wp_error($terms) || empty($terms)) continue;

      $formattedTerms = [];
      foreach ($terms as $term) {
        $termData = ['id' => $term->term_id, 'name' => $term->name];
        $translatedTermName = $this->attributeHelper->getTermTranslation($term->term_id, $term->name);
        if ($translatedTermName !== $term->name) {
          $termData['translated_name'] = $translatedTermName;
        }
        $termData['slug'] = $term->slug;
        $termData = $this->attributeHelper->addTermTypeSpecificData($termData, $term, $displayType);
        $formattedTerms[] = $termData;
      }

      $attributeNameTranslated = $this->attributeHelper->getAttributeTranslation($attributeId, $attributeData->name);
      $attributeEntry = ['id' => $attributeId, 'name' => $attributeData->name];
      if ($attributeNameTranslated !== $attributeData->name) {
        $attributeEntry['translated_name'] = $attributeNameTranslated;
      }
      $attributeEntry['taxonomy'] = $taxonomy;
      $attributeEntry['has_variations'] = (bool) $attributeObj->get_variation();
      $attributeEntry['display_type'] = $displayType;
      $attributeEntry['terms'] = $formattedTerms;
      $attributesData[] = $attributeEntry;
    }

    // Append-Only Filter: Modify the array of mapped attributes before sending
    $attributesData = apply_filters('ecommerce_core_product_enriched_attributes_data', $attributesData, $product);

    return ['attributes' => $attributesData];
  }

  /**
   * Add enriched attribute data to the cart item response.
   *
   * @param array $cartItem The original cart item data array from WC_Cart.
   * @return array Data to add under the extension namespace.
   */
  public function extendCartItemData($cartItem): array
  {
    $product = $cartItem['data'] ?? null;

    // Check for basic product validity
    if (!class_exists('WooCommerce') || !($product instanceof \WC_Product)) {
      return ['attributes' => []];
    }

    $attributesData = [];

    // --- SCENARIO 1: Variable Product (Variation) ---
    // We need to match the specific selected attributes for this variation.
    if ($product instanceof \WC_Product_Variation) {
      $variationAttributes = $product->get_variation_attributes();

      foreach ($variationAttributes as $attributeTaxonomy => $termSlug) {
        $attributeId = wc_attribute_taxonomy_id_by_name(str_replace('attribute_', '', $attributeTaxonomy));
        if (!$attributeId) continue;

        $attributeData = wc_get_attribute($attributeId);
        if (!$attributeData) continue;

        $displayType = $this->attributeHelper->getAttributeDisplayType($attributeId);
        $taxonomyName = $attributeData->slug;
        $term = get_term_by('slug', $termSlug, $taxonomyName);
        if (!$term || is_wp_error($term)) continue;

        $formattedTerm = ['id' => $term->term_id, 'name' => $term->name];
        $translatedTermName = $this->attributeHelper->getTermTranslation($term->term_id, $term->name);
        if ($translatedTermName !== $term->name) {
          $formattedTerm['translated_name'] = $translatedTermName;
        }
        $formattedTerm['slug'] = $term->slug;
        $formattedTerm = $this->attributeHelper->addTermTypeSpecificData($formattedTerm, $term, $displayType);

        $attributeNameTranslated = $this->attributeHelper->getAttributeTranslation($attributeId, $attributeData->name);
        $attributeEntry = ['id' => $attributeId, 'name' => $attributeData->name];
        if ($attributeNameTranslated !== $attributeData->name) {
          $attributeEntry['translated_name'] = $attributeNameTranslated;
        }
        $attributeEntry['taxonomy'] = $taxonomyName;
        $attributeEntry['has_variations'] = true;
        $attributeEntry['display_type'] = $displayType;
        $attributeEntry['terms'] = [$formattedTerm];
        $attributesData[] = $attributeEntry;
      }
    }
    // --- SCENARIO 2: Simple Product ---
    // We want to display its visible attributes (e.g. "Material: Cotton").
    // Unlike variations, we might have multiple terms for one attribute, but cart usually displays them as a list.
    else {
      $attributes = $product->get_attributes();

      // Sort attributes by position
      uasort($attributes, function ($a, $b) {
        return $a->get_position() <=> $b->get_position();
      });

      foreach ($attributes as $attributeObj) {
        // Only process taxonomy-based attributes that are set to be visible on the product page
        if (!$attributeObj->is_taxonomy() || !$attributeObj->get_visible()) {
          continue;
        }

        $taxonomy = $attributeObj->get_name();
        $attributeId = wc_attribute_taxonomy_id_by_name(str_replace('pa_', '', $taxonomy));
        if (!$attributeId) continue;

        $attributeData = wc_get_attribute($attributeId);
        if (!$attributeData) continue;

        $displayType = $this->attributeHelper->getAttributeDisplayType($attributeId);

        // --- CHANGE START: Enforce 'menu_order' sorting here as well ---
        $terms = wc_get_product_terms($product->get_id(), $taxonomy, [
          'fields'  => 'all',
          'orderby' => 'menu_order',
          'order'   => 'ASC'
        ]);
        // --- CHANGE END ---

        if (is_wp_error($terms) || empty($terms)) continue;

        $formattedTerms = [];
        foreach ($terms as $term) {
          $termData = ['id' => $term->term_id, 'name' => $term->name];
          $translatedTermName = $this->attributeHelper->getTermTranslation($term->term_id, $term->name);
          if ($translatedTermName !== $term->name) {
            $termData['translated_name'] = $translatedTermName;
          }
          $termData['slug'] = $term->slug;
          $termData = $this->attributeHelper->addTermTypeSpecificData($termData, $term, $displayType);
          $formattedTerms[] = $termData;
        }

        $attributeNameTranslated = $this->attributeHelper->getAttributeTranslation($attributeId, $attributeData->name);
        $attributeEntry = ['id' => $attributeId, 'name' => $attributeData->name];
        if ($attributeNameTranslated !== $attributeData->name) {
          $attributeEntry['translated_name'] = $attributeNameTranslated;
        }

        $attributeEntry['taxonomy'] = $taxonomy;
        $attributeEntry['has_variations'] = false;
        $attributeEntry['display_type'] = $displayType;
        $attributeEntry['terms'] = $formattedTerms;

        $attributesData[] = $attributeEntry;
      }
    }

    // Append-Only Filter: Modify the array of mapped attributes before sending
    $attributesData = apply_filters('ecommerce_core_cart_item_enriched_attributes_data', $attributesData, $cartItem, $product);

    return ['attributes' => $attributesData];
  }

  /**
   * Registers product schema.
   *
   * @return array
   */
  public function extendProductSchema(): array
  {
    $schema = [
      'attributes' => [
        'description' => 'Zenginleştirilmiş ürün özellik verisi',
        'type' => 'array',
        'items' => [
          'type' => 'object',
          'properties' => [
            'id' => ['description' => 'Özellik ID', 'type' => 'integer', 'context' => ['view', 'edit'], 'readonly' => true],
            'name' => ['description' => 'Özellik adı (varsayılan dil)', 'type' => 'string', 'context' => ['view', 'edit'], 'readonly' => true],
            'translated_name' => ['description' => 'Özellik adı (geçerli dile çevrilmiş)', 'type' => 'string', 'context' => ['view', 'edit'], 'readonly' => true],
            'taxonomy' => ['description' => 'Özellik taksonomi adı', 'type' => 'string', 'context' => ['view', 'edit'], 'readonly' => true],
            'has_variations' => ['description' => 'Özellik varyasyon için kullanılıyor mu', 'type' => 'boolean', 'context' => ['view', 'edit'], 'readonly' => true],
            'display_type' => ['description' => 'Özellik gösterim tipi', 'type' => 'string', 'enum' => ['color', 'button-text', 'button-image'], 'context' => ['view', 'edit'], 'readonly' => true],
            'terms' => [
              'description' => 'Özellik terimleri',
              'type' => 'array',
              'items' => [
                'type' => 'object',
                'properties' => [
                  'id' => ['description' => 'Terim ID', 'type' => 'integer', 'context' => ['view', 'edit'], 'readonly' => true],
                  'name' => ['description' => 'Terim adı (varsayılan dil)', 'type' => 'string', 'context' => ['view', 'edit'], 'readonly' => true],
                  'translated_name' => ['description' => 'Terim adı (geçerli dile çevrilmiş)', 'type' => 'string', 'context' => ['view', 'edit'], 'readonly' => true],
                  'slug' => ['description' => 'Terim slug\'ı', 'type' => 'string', 'context' => ['view', 'edit'], 'readonly' => true],
                  'type' => ['description' => 'Terim gösterim tipi (özellikten miras)', 'type' => 'string', 'enum' => ['color', 'button-text', 'button-image'], 'context' => ['view', 'edit'], 'readonly' => true],
                  'color' => ['description' => 'Renk tipi için renk değeri', 'type' => 'string', 'context' => ['view', 'edit'], 'readonly' => true],
                  'button-text' => ['description' => 'Button-text tipi için metin değeri', 'type' => 'string', 'context' => ['view', 'edit'], 'readonly' => true],
                  'button-image' => [
                    'description' => 'Button-image tipi için görsel verisi',
                    'type' => 'object',
                    'properties' => [
                      'id' => ['description' => 'Görsel ID', 'type' => 'integer', 'context' => ['view', 'edit'], 'readonly' => true],
                      'src' => ['description' => 'Görsel URL', 'type' => 'string', 'context' => ['view', 'edit'], 'readonly' => true],
                      'thumbnail' => ['description' => 'Görsel küçük boyutlu URL', 'type' => 'string', 'context' => ['view', 'edit'], 'readonly' => true],
                    ],
                    'context' => ['view', 'edit'],
                    'readonly' => true,
                  ],
                ],
              ],
              'context' => ['view', 'edit'],
              'readonly' => true,
            ],
          ],
        ],
        'context' => ['view', 'edit'],
        'readonly' => true,
      ],
    ];

    return apply_filters('ecommerce_core_product_enriched_attributes_schema', $schema);
  }

  /**
   * Define the schema for the enriched cart item attribute data.
   *
   * @return array Schema definition.
   */
  public function extendCartItemSchema(): array
  {
    $productSchema = $this->extendProductSchema();
    $attributeSchema = $productSchema['attributes'] ?? [];

    if (isset($attributeSchema['items']['properties']['terms'])) {
      $attributeSchema['items']['properties']['terms']['description'] = 'Bu varyasyon için seçili özellik terimi.';
      // Note: For simple products, there might be multiple terms, so we shouldn't strictly limit maxItems to 1 in logic,
      // but the schema description is just metadata.
    }
    if (isset($attributeSchema['items']['properties']['has_variations'])) {
      $attributeSchema['items']['properties']['has_variations']['description'] = 'Özellik varyasyon için kullanılıyor mu';
    }
    if (isset($attributeSchema['items']['properties']['display_type'])) {
      // Allow overriding the valid enum values via filter to prevent schema validation errors if custom types are added
      $validTypes = apply_filters('ecommerce_core_valid_attribute_display_types', ['color', 'button-text', 'button-image']);
      $attributeSchema['items']['properties']['display_type']['enum'] = $validTypes;
    }
    if (isset($attributeSchema['items']['properties']['terms']['items']['properties']['type'])) {
      $validTypes = apply_filters('ecommerce_core_valid_attribute_display_types', ['color', 'button-text', 'button-image']);
      $attributeSchema['items']['properties']['terms']['items']['properties']['type']['enum'] = $validTypes;
    }

    $schema = ['attributes' => $attributeSchema];

    return apply_filters('ecommerce_core_cart_item_enriched_attributes_schema', $schema);
  }
}
