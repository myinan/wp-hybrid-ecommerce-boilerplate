<?php

namespace App\Features\Product\StoreApiExtensions\ProductVariationGallery\Api;

use App\Shared\Api\WCStoreApi\StoreApiExtenderBase;
use App\Features\Product\StoreApiExtensions\ProductVariationGallery\Model\VariationGalleryModel;
use Automattic\WooCommerce\StoreApi\Schemas\V1\ProductSchema;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Extends WooCommerce Store API with variation gallery data.
 */
class VariationGalleryStoreApiExtender extends StoreApiExtenderBase
{
  private VariationGalleryModel $model;

  /**
   * Constructor.
   *
   * @param VariationGalleryModel $model The data model for the variation gallery.
   */
  public function __construct(VariationGalleryModel $model)
  {
    parent::__construct('variation_gallery');
    $this->model = $model;

    // Master Kill-Switch
    if (apply_filters('ecommerce_core_enable_variation_gallery_extender', true)) {
      if (class_exists(ProductSchema::class)) {
        $this->registerEndpoint(ProductSchema::IDENTIFIER);
      }
    }
  }

  public function extendProductData($product): array
  {
    if (!class_exists('WooCommerce') || !($product instanceof \WC_Product)) {
      return ['items' => []];
    }

    $galleryData = [];

    if ($product->is_type('variation')) {
      $variationId = $product->get_id();
      $galleryData = $this->model->formatGalleryData($variationId);
    }

    // Filter: Modify gallery payload before sending
    $galleryData = apply_filters('ecommerce_core_variation_gallery_data', $galleryData, $product);

    return ['items' => $galleryData];
  }

  public function extendProductSchema(): array
  {
    $schema = [
      'items' => [
        'description' => 'Varyasyon galeri resimleri',
        'type' => 'array',
        'items' => [
          'type' => 'object',
          'properties' => [
            'id' => ['description' => 'Resim ID', 'type' => 'integer', 'context' => ['view', 'edit'], 'readonly' => true],
            'src' => ['description' => 'Resim URL', 'type' => 'string', 'format' => 'uri', 'context' => ['view', 'edit'], 'readonly' => true],
            'name' => ['description' => 'Resim adı', 'type' => 'string', 'context' => ['view', 'edit'], 'readonly' => true],
            'alt' => ['description' => 'Resim alternatif metni', 'type' => 'string', 'context' => ['view', 'edit'], 'readonly' => true],
            'thumbnail' => ['description' => 'Küçük resim URL', 'type' => 'string', 'format' => 'uri', 'context' => ['view', 'edit'], 'readonly' => true],
            'srcset' => ['description' => 'Duyarlı resim srcset özelliği', 'type' => 'string', 'context' => ['view', 'edit'], 'readonly' => true],
            'sizes' => ['description' => 'Duyarlı resim sizes özelliği', 'type' => 'string', 'context' => ['view', 'edit'], 'readonly' => true],
          ],
        ],
        'readonly' => true,
      ],
    ];

    return apply_filters('ecommerce_core_variation_gallery_schema', $schema);
  }
}
