<?php

namespace App\Core\Seo;

use WC_Product;

/**
 * Generates JSON-LD Structured Data for SEO.
 * Handles Product, Breadcrumb, and Organization schemas.
 */
class SchemaGeneratorService
{
  public function getHeadJsonLd(): string
  {
    $schemas = [];

    // 1. Organization Schema (Global)
    $orgSchema = $this->getOrganizationSchema();
    if (!empty($orgSchema)) {
      $schemas[] = $orgSchema;
    }

    // 2. Product Schema (Single Product)
    if (function_exists('is_product') && is_product()) {
      $product = wc_get_product(get_the_ID());
      if ($product) {
        $prodSchema = $this->getProductSchema($product);
        if (!empty($prodSchema)) {
          $schemas[] = $prodSchema;
        }
      }
    }

    // 3. Breadcrumb Schema (Global except Home)
    if (!is_front_page()) {
      $breadSchema = $this->getBreadcrumbSchema();
      if (!empty($breadSchema)) {
        $schemas[] = $breadSchema;
      }
    }

    // Allow themes or other plugins to add entirely new schemas or modify the whole array
    $schemas = apply_filters('ecommerce_core_schema_all', $schemas);

    // Combine and return
    $output = '';
    foreach ($schemas as $schema) {
      if (!empty($schema)) {
        $output .= '<script type="application/ld+json">' . json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>' . "\n";
      }
    }

    return $output;
  }

  private function getOrganizationSchema(): array
  {
    $logoUrl = function_exists('get_field') ? get_field('theme_header_logo', 'option') : '';

    $data = [
      '@context' => 'https://schema.org',
      '@type'    => 'Organization',
      'name'     => get_bloginfo('name'),
      'url'      => home_url(),
      'logo'     => $logoUrl,
    ];

    // Allow the client theme to modify the Organization Schema
    return apply_filters('ecommerce_core_schema_organization', $data);
  }

  private function getProductSchema(WC_Product $product): array
  {
    $data = [
      '@context'    => 'https://schema.org/',
      '@type'       => 'Product',
      'name'        => $product->get_name(),
      'image'       => wp_get_attachment_url($product->get_image_id()),
      'description' => wp_strip_all_tags($product->get_short_description() ?: $product->get_description()),
      'sku'         => $product->get_sku(),
      'offers'      => [
        '@type'         => 'Offer',
        'priceCurrency' => get_woocommerce_currency(),
        'price'         => $product->get_price(),
        'availability'  => $product->is_in_stock() ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
        'url'           => get_permalink($product->get_id()),
      ],
    ];

    if ($product->get_average_rating() > 0) {
      $data['aggregateRating'] = [
        '@type'       => 'AggregateRating',
        'ratingValue' => $product->get_average_rating(),
        'reviewCount' => $product->get_review_count(),
      ];
    }

    // Allow the client theme to modify the Product Schema (e.g., adding Brand, MPN, etc.)
    return apply_filters('ecommerce_core_schema_product', $data, $product);
  }

  /**
   * Generates a simplified breadcrumb list.
   * Structure: Home > Shop > [Product Name / Current Page]
   */
  private function getBreadcrumbSchema(): array
  {
    $items = [];
    $position = 1;

    // 1. Home (Level 1)
    $items[] = [
      '@type' => 'ListItem',
      'position' => $position++,
      'name' => 'Home',
      'item' => home_url()
    ];

    // 2. Shop Archive (Level 2 - For all Commerce pages)
    if (class_exists('WooCommerce') && (is_woocommerce() || is_cart() || is_checkout() || is_account_page())) {
      $shopPageId = wc_get_page_id('shop');
      if ($shopPageId) {
        $items[] = [
          '@type' => 'ListItem',
          'position' => $position++,
          'name' => get_the_title($shopPageId),
          'item' => get_permalink($shopPageId)
        ];
      }

      // 3. Single Product (Level 3)
      if (is_product()) {
        $items[] = [
          '@type' => 'ListItem',
          'position' => $position++,
          'name' => get_the_title(),
          'item' => get_permalink()
        ];
      }
    }
    // 3. Standard Pages (Level 2)
    elseif (is_page() || is_singular()) {
      $items[] = [
        '@type' => 'ListItem',
        'position' => $position++,
        'name' => get_the_title(),
        'item' => get_permalink()
      ];
    }

    $data = [
      '@context' => 'https://schema.org',
      '@type'    => 'BreadcrumbList',
      'itemListElement' => $items
    ];

    // Allow the client theme to modify the Breadcrumb Schema
    return apply_filters('ecommerce_core_schema_breadcrumb', $data);
  }
}
