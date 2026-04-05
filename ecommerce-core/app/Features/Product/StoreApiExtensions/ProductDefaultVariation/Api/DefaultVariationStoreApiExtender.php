<?php

namespace App\Features\Product\StoreApiExtensions\ProductDefaultVariation\Api;

use App\Shared\Api\WCStoreApi\StoreApiExtenderBase;
use App\Features\Product\Shared\ProductAttributeDataHelper;
use App\Shared\Logger\LoggerInterface;
use Automattic\WooCommerce\StoreApi\Schemas\V1\ProductSchema;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Extends Store API with default variation data for variable products.
 */
class DefaultVariationStoreApiExtender extends StoreApiExtenderBase
{
  /**
   * @var ProductAttributeDataHelper
   */
  private ProductAttributeDataHelper $attributeHelper;
  private LoggerInterface $logger;

  public function __construct(ProductAttributeDataHelper $attributeHelper, LoggerInterface $logger)
  {
    parent::__construct('default_variation');
    $this->attributeHelper = $attributeHelper;
    $this->logger = $logger;

    // Master Kill-Switch
    if (apply_filters('ecommerce_core_enable_default_variation_extender', true)) {
      if (class_exists(ProductSchema::class)) {
        $this->registerEndpoint(ProductSchema::IDENTIFIER);
      }
    }
  }

  /**
   * Add default variation data to product responses.
   *
   * @param object $product The product object.
   * @return array Additional data for the API response.
   */
  public function extendProductData($product): array
  {
    if (!class_exists('WooCommerce') || !($product instanceof \WC_Product)) {
      return [];
    }

    if (!$product->is_type('variable')) {
      return [];
    }

    $bestMatchingVariation = $this->findBestMatchingVariation($product);

    if (!$bestMatchingVariation) {
      // Log this event as it likely indicates a catalog setup issue (empty variable product)
      $this->logger->debug('DefaultVariation: No concrete variation found for variable product.', [
        'product_id' => $product->get_id(),
        'sku' => $product->get_sku()
      ]);
      return [];
    }

    $data = $this->prepareVariationData($bestMatchingVariation);

    // Append-Only Filter: Modify the final payload
    return apply_filters('ecommerce_core_default_variation_data', $data, $bestMatchingVariation, $product);
  }

  /**
   * Checks if a given variation has all its attributes specifically defined (i.e., no "Any").
   *
   * @param \WC_Product_Variation $variation The variation to check.
   * @return bool True if all attributes have a specific value, false otherwise.
   */
  private function isConcreteVariation(\WC_Product_Variation $variation): bool
  {
    $attributes = $variation->get_attributes();
    // In WooCommerce, an attribute set to "Any" has an empty string as its value.
    foreach ($attributes as $value) {
      if ($value === '') {
        return false;
      }
    }
    return true;
  }

  /**
   * Finds the best matching variation for display based on a prioritized ruleset.
   * Priority: 1. Explicitly set *concrete* default. 2. First *concrete*, in-stock & on-sale. 3. First *concrete*, in-stock. 4. First available *concrete*.
   *
   * @param \WC_Product $product The variable product.
   * @return \WC_Product_Variation|null The best matching variation or null if no concrete variation is found.
   */
  private function findBestMatchingVariation(\WC_Product $product): ?\WC_Product_Variation
  {
    // --- ALGORITHM BYPASS HOOK ---
    // If a theme wants to implement custom logic (e.g. "always show the cheapest variation"),
    // they can hook here and return a WC_Product_Variation object to skip the core logic entirely.
    $themeOverride = apply_filters('ecommerce_core_override_best_matching_variation', null, $product);
    if ($themeOverride instanceof \WC_Product_Variation) {
      return $themeOverride;
    }

    $defaultAttributes = $product->get_default_attributes();

    // Priority 1: Try to find the variation matching the default attributes set in the admin.
    if (!empty($defaultAttributes)) {
      $dataStore = \WC_Data_Store::load('product');
      // Pass the full product object, not just the ID.
      $defaultVariationId = $dataStore->find_matching_product_variation($product, $defaultAttributes);

      if ($defaultVariationId > 0) {
        $defaultVariation = wc_get_product($defaultVariationId);
        // CRITICAL CHECK: Ensure the found default variation is "concrete" (has no "Any" attributes).
        if ($defaultVariation instanceof \WC_Product_Variation && $this->isConcreteVariation($defaultVariation)) {
          return $defaultVariation; // Found a perfect, concrete default match.
        }
      }
    }

    // --- Fallback Logic ---
    // This runs if no explicit, concrete default is found.
    $availableVariations = $product->get_available_variations('objects');
    if (empty($availableVariations)) {
      return null;
    }

    $inStockOnSale = null;
    $inStock = null;

    foreach ($availableVariations as $variation) {
      // Skip any variation that is not fully defined (has an "Any" attribute).
      if (!$this->isConcreteVariation($variation)) {
        continue;
      }

      if ($variation->is_in_stock()) {
        // Priority 2: First concrete variation that is both in stock and on sale.
        if ($variation->is_on_sale() && !$inStockOnSale) {
          $inStockOnSale = $variation;
          // This is the best possible fallback, no need to continue looping.
          break;
        }
        // Priority 3: First concrete variation that is just in stock.
        if (!$inStock) {
          $inStock = $variation;
          // Don't break here, we might still find a better (on-sale) one.
        }
      }
    }

    // Return based on the priority of what was found.
    if ($inStockOnSale) {
      return $inStockOnSale;
    }
    if ($inStock) {
      return $inStock;
    }

    // Priority 4: Ultimate fallback to the very first available *concrete* variation, regardless of stock status.
    foreach ($availableVariations as $variation) {
      if ($this->isConcreteVariation($variation)) {
        return $variation;
      }
    }

    // If we reach here, it means NO concrete variations exist for this product at all.
    return null;
  }

  /**
   * Calculate low stock remaining.
   * Returns the stock quantity if it is below or equal to the low stock threshold.
   *
   * @param \WC_Product_Variation $variation
   * @return int|null
   */
  private function getLowStockRemaining(\WC_Product_Variation $variation): ?int
  {
    if (!$variation->managing_stock()) {
      return null;
    }

    $stock_quantity = $variation->get_stock_quantity();
    if (is_null($stock_quantity)) {
      return null;
    }

    $low_stock_amount = $variation->get_low_stock_amount();

    // If stock is less than or equal to threshold, return the number.
    if ($stock_quantity <= $low_stock_amount) {
      return (int) $stock_quantity;
    }

    return null;
  }

  /**
   * Prepare variation data for API response.
   *
   * @param \WC_Product_Variation $variation The variation object.
   * @return array Formatted variation data.
   */
  private function prepareVariationData($variation): array
  {
    $decimals = wc_get_price_decimals();
    $toMinorUnits = fn($priceValue) => $priceValue === '' || $priceValue === null ? '' : number_format(round((float) $priceValue * 10 ** $decimals), 0, '', '');

    $variationAttributes = [];
    // --- Use the more reliable `get_attributes()` method. ---
    foreach ($variation->get_attributes() as $taxonomy => $termSlug) {
      // Skip empty slugs which can sometimes happen
      if (empty($termSlug)) continue;

      // --- The $taxonomy key is now the clean taxonomy slug (e.g., 'pa_color'). ---
      $attributeId = wc_attribute_taxonomy_id_by_name($taxonomy);
      if (!$attributeId) continue;

      $attributeData = wc_get_attribute($attributeId);
      if (!$attributeData) continue;

      $term = get_term_by('slug', $termSlug, $attributeData->slug);
      if (!$term || is_wp_error($term)) continue;

      $termData = ['id' => $term->term_id, 'name' => $term->name];
      $translatedTermName = $this->attributeHelper->getTermTranslation($term->term_id, $term->name);
      if ($translatedTermName !== $term->name) {
        $termData['translated_name'] = $translatedTermName;
      }
      $termData['slug'] = $term->slug;

      $attributeNameTranslated = $this->attributeHelper->getAttributeTranslation($attributeId, $attributeData->name);
      $attributeEntry = ['id' => $attributeId, 'name' => $attributeData->name];
      if ($attributeNameTranslated !== $attributeData->name) {
        $attributeEntry['translated_name'] = $attributeNameTranslated;
      }
      // --- Add the correct taxonomy slug to the response. ---
      $attributeEntry['taxonomy'] = $attributeData->slug;
      $attributeEntry['term'] = $termData;

      $variationAttributes[] = $attributeEntry;
    }

    $max_stock = $variation->get_max_purchase_quantity();

    return [
      'id' => $variation->get_id(),
      'sku' => $variation->get_sku(),
      'price' => $toMinorUnits($variation->get_price()),
      'regular_price' => $toMinorUnits($variation->get_regular_price()),
      'sale_price' => $toMinorUnits($variation->get_sale_price()),
      'on_sale' => $variation->is_on_sale(),
      'stock_status' => $variation->get_stock_status(),
      'is_on_backorder' => $variation->is_on_backorder(),
      'low_stock_remaining' => $this->getLowStockRemaining($variation),
      'min_stock' => $variation->get_min_purchase_quantity(),
      'max_stock' => $max_stock < 0 ? 9999 : $max_stock,
      'image' => $this->getVariationImage($variation),
      'attributes' => $variationAttributes,
    ];
  }

  /**
   * Get variation image data with enhanced properties.
   *
   * @param \WC_Product_Variation $variation The variation object.
   * @return array Image data.
   */
  private function getVariationImage($variation): array
  {
    $imageId = $variation->get_image_id();
    if (!$imageId) return [];

    $imageSrc = wp_get_attachment_image_src($imageId, 'full');
    return [
      'id' => (int) $imageId,
      'src' => $imageSrc[0] ?? '',
      'thumbnail' => wp_get_attachment_image_src($imageId, 'thumbnail')[0] ?? '',
      'srcset' => wp_get_attachment_image_srcset($imageId, 'full') ?: '',
      'sizes' => wp_get_attachment_image_sizes($imageId, 'full') ?: '',
      'name' => get_the_title($imageId) ?: '',
      'alt' => get_post_meta($imageId, '_wp_attachment_image_alt', true) ?: '',
    ];
  }

  /**
   * Define the schema for default variation data.
   *
   * @return array Schema for the API response.
   */
  public function extendProductSchema(): array
  {
    $schema = [
      'id' => ['description' => 'Default variation ID', 'type' => 'integer', 'readonly' => true],
      'sku' => ['description' => 'Default variation SKU', 'type' => 'string', 'readonly' => true],
      'price' => ['description' => 'Current price (minor units)', 'type' => 'string', 'readonly' => true],
      'regular_price' => ['description' => 'Regular price (minor units)', 'type' => 'string', 'readonly' => true],
      'sale_price' => ['description' => 'Sale price (minor units)', 'type' => 'string', 'readonly' => true],
      'on_sale' => ['description' => 'Is on sale', 'type' => 'boolean', 'readonly' => true],
      'stock_status' => ['description' => 'Stock status', 'type' => 'string', 'readonly' => true],
      'is_on_backorder' => ['description' => 'Is currently on backorder', 'type' => 'boolean', 'readonly' => true],
      'low_stock_remaining' => ['description' => 'Remaining stock if low, otherwise null', 'type' => ['integer', 'null'], 'readonly' => true],
      'min_stock' => ['description' => 'Minimum stock quantity that can be purchased.', 'type' => 'integer', 'readonly' => true],
      'max_stock' => ['description' => 'Maximum stock quantity that can be purchased.', 'type' => 'integer', 'readonly' => true],
      'image' => [
        'description' => 'Variation image',
        'type' => 'object',
        'readonly' => true,
        'properties' => [
          'id' => ['description' => 'Image ID', 'type' => 'integer'],
          'src' => ['description' => 'Full size image URL', 'type' => 'string'],
          'thumbnail' => ['description' => 'Thumbnail size image URL', 'type' => 'string'],
          'srcset' => ['description' => 'Image srcset attribute', 'type' => 'string'],
          'sizes' => ['description' => 'Image sizes attribute', 'type' => 'string'],
          'name' => ['description' => 'Image name', 'type' => 'string'],
          'alt' => ['description' => 'Image alt text', 'type' => 'string'],
        ],
      ],
      'attributes' => [
        'description' => 'Variation attributes',
        'type' => 'array',
        'readonly' => true,
        'items' => [
          'type' => 'object',
          'properties' => [
            'id' => ['description' => 'Attribute ID', 'type' => 'integer'],
            'name' => ['description' => 'Attribute name', 'type' => 'string'],
            'translated_name' => ['description' => 'Translated attribute name', 'type' => 'string'],
            'taxonomy' => ['description' => 'Attribute taxonomy slug', 'type' => 'string'],
            'term' => [
              'type' => 'object',
              'properties' => [
                'id' => ['description' => 'Term ID', 'type' => 'integer'],
                'name' => ['description' => 'Term name', 'type' => 'string'],
                'translated_name' => ['description' => 'Translated term name', 'type' => 'string'],
                'slug' => ['description' => 'Term slug', 'type' => 'string'],
              ]
            ]
          ]
        ]
      ],
    ];

    return apply_filters('ecommerce_core_default_variation_schema', $schema);
  }
}
