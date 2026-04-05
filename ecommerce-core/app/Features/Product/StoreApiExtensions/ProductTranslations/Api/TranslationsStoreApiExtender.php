<?php

namespace App\Features\Product\StoreApiExtensions\ProductTranslations\Api;

use App\Shared\Api\WCStoreApi\StoreApiExtenderBase;
use App\Features\Product\StoreApiExtensions\ProductTranslations\Model\ProductTranslationModel;
use App\Shared\Lang\LanguageManager\LanguageManagerInterface;
use Automattic\WooCommerce\StoreApi\Schemas\V1\ProductSchema;
use Automattic\WooCommerce\StoreApi\Schemas\V1\CartItemSchema;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Extends WooCommerce Store API with translation data.
 */
class TranslationsStoreApiExtender extends StoreApiExtenderBase
{
  private ProductTranslationModel $productModel;
  private LanguageManagerInterface $languageManager;

  /**
   * The constructor now accepts its dependencies via interfaces.
   */
  public function __construct(ProductTranslationModel $productModel, LanguageManagerInterface $languageManager)
  {
    parent::__construct('product_translations');
    $this->productModel = $productModel;
    $this->languageManager = $languageManager;

    // Master Kill-Switch
    if (apply_filters('ecommerce_core_enable_product_translations_extender', true)) {
      // Explicitly register endpoints
      if (class_exists(ProductSchema::class)) {
        $this->registerEndpoint(ProductSchema::IDENTIFIER);
      }
      if (class_exists(CartItemSchema::class)) {
        $this->registerEndpoint(CartItemSchema::IDENTIFIER);
      }
    }
  }

  /**
   * Extends product data with translations
   *
   * @param object $product The product object
   * @return array Extended data
   */
  public function extendProductData($product): array
  {
    if (!class_exists('WooCommerce') || !($product instanceof \WC_Product)) {
      return [];
    }

    if ($product->is_type('variation')) {
      return [];
    }

    $currentLanguage = $this->languageManager->getCurrentLanguageCode();
    $defaultLanguage = $this->languageManager->getDefaultLanguageCode();

    if ($currentLanguage === $defaultLanguage) {
      return apply_filters('ecommerce_core_product_translations_data', [], $product, $currentLanguage);
    }

    $productId = $product->get_id();
    $translation = $this->productModel->getTranslations($productId, $currentLanguage);

    $data = !empty($translation) ? [$currentLanguage => $translation] : [];

    return apply_filters('ecommerce_core_product_translations_data', $data, $product, $currentLanguage);
  }

  /**
   * Extends cart item data with translations.
   *
   * @param array $cartItem Cart item data from WC_Cart.
   * @return array Extended data.
   */
  public function extendCartItemData($cartItem): array
  {
    $product = $cartItem['data'] ?? null;
    if (!class_exists('WooCommerce') || !($product instanceof \WC_Product)) {
      return [];
    }

    $sourceProductId = $product->get_id();
    if ($product instanceof \WC_Product_Variation) {
      $parentId = $product->get_parent_id();
      if ($parentId) {
        $sourceProductId = $parentId;
      }
    }

    $currentLanguage = $this->languageManager->getCurrentLanguageCode();
    $defaultLanguage = $this->languageManager->getDefaultLanguageCode();

    if ($currentLanguage === $defaultLanguage) {
      return apply_filters('ecommerce_core_cart_item_translations_data', [], $cartItem, $product, $currentLanguage);
    }

    $translation = $this->productModel->getTranslations($sourceProductId, $currentLanguage);

    $data = !empty($translation) ? [$currentLanguage => $translation] : [];

    return apply_filters('ecommerce_core_cart_item_translations_data', $data, $cartItem, $product, $currentLanguage);
  }

  /**
   * Register schema for translations
   *
   * @return array Schema definition
   */
  public function extendProductSchema(): array
  {
    $schema = [];
    $currentLanguage = $this->languageManager->getCurrentLanguageCode();
    $defaultLanguage = $this->languageManager->getDefaultLanguageCode();

    if ($currentLanguage === $defaultLanguage) {
      return apply_filters('ecommerce_core_product_translations_schema', $schema, $currentLanguage);
    }

    $languageName = $this->languageManager->getLanguageName($currentLanguage);

    $schema[$currentLanguage] = [
      'description' => $languageName . ' çevirileri',
      'type' => 'object',
      'context' => ['view', 'edit'],
      'readonly' => true,
      'properties' => [
        'name' => ['description' => 'Çevrilmiş isim', 'type' => 'string', 'context' => ['view', 'edit'], 'readonly' => true],
        'short_description' => ['description' => 'Çevrilmiş kısa açıklama', 'type' => 'string', 'context' => ['view', 'edit'], 'readonly' => true],
        'description' => ['description' => 'Çevrilmiş açıklama', 'type' => 'string', 'context' => ['view', 'edit'], 'readonly' => true],
      ],
    ];

    return apply_filters('ecommerce_core_product_translations_schema', $schema, $currentLanguage);
  }

  public function extendCartItemSchema(): array
  {
    $schema = $this->extendProductSchema();
    return apply_filters('ecommerce_core_cart_item_translations_schema', $schema);
  }
}
