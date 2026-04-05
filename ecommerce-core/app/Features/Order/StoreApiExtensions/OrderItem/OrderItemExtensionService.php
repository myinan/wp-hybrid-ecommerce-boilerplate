<?php

namespace App\Features\Order\StoreApiExtensions\OrderItem;

use WC_Order;
use App\Features\Product\StoreApiExtensions\ProductEnrichedAttributes\Api\EnrichedAttributesStoreApiExtender;
use App\Features\Product\StoreApiExtensions\ProductTranslations\Api\TranslationsStoreApiExtender;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Service responsible for extending order line items.
 * Handles ID resolution and injection of product-specific extensions (attributes, translations).
 */
class OrderItemExtensionService
{
  private EnrichedAttributesStoreApiExtender $attributesExtender;
  private TranslationsStoreApiExtender $translationsExtender;

  public function __construct(
    EnrichedAttributesStoreApiExtender $attributesExtender,
    TranslationsStoreApiExtender $translationsExtender
  ) {
    $this->attributesExtender = $attributesExtender;
    $this->translationsExtender = $translationsExtender;
  }

  /**
   * Iterates through order items and injects extended product data.
   *
   * @param array $items The 'items' array from the API response.
   * @param WC_Order $order The WooCommerce order object.
   * @return array The modified items array.
   */
  public function extendOrderItems(array $items, WC_Order $order): array
  {
    $orderItems = $order->get_items();

    foreach ($items as &$item) { // Use reference to modify in place
      // The `id` from the core response is the order_item_id
      $orderItemId = $item['id'];

      if (!isset($orderItems[$orderItemId])) {
        continue;
      }

      /** @var \WC_Order_Item_Product $orderItem */
      $orderItem = $orderItems[$orderItemId];
      $product = $orderItem->get_product();

      if ($product) {
        // Prepare a cart-like structure required by the product extenders
        $cartItemLike = ['data' => $product];

        // Initialize extensions if not present
        if (!isset($item['extensions'])) {
          $item['extensions'] = [];
        }

        // --- 1. Inject Custom Item IDs ---
        // This groups all ID related info for the frontend to resolve correctly
        $item['extensions']['item_ids'] = [
          'product_id'   => $orderItem->get_product_id(),
          'variation_id' => $orderItem->get_variation_id(),
          'parent_id'    => $product->is_type('variation') ? $product->get_parent_id() : 0,
        ];

        // --- 2. Inject Product Extensions via specific services ---
        $item['extensions']['enriched_attributes'] = $this->attributesExtender->extendCartItemData($cartItemLike);
        $item['extensions']['product_translations'] = $this->translationsExtender->extendCartItemData($cartItemLike);

        // Allow theme to inject custom data at the ITEM level
        // e.g. "Engraving Text: I love you"
        $item = apply_filters('ecommerce_core_store_api_order_item_extensions', $item, $orderItem, $product);
      }
    }
    unset($item);

    return apply_filters('ecommerce_core_store_api_order_items_array', $items, $order);
  }
}
