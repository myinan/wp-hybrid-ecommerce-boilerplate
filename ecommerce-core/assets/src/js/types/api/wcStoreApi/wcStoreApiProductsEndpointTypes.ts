/**
 * This file defines the TypeScript types for the RAW JSON responses
 * received directly from the WooCommerce Store API V1 endpoints.
 * FINAL version based on translated API responses.
 * - `/wc/store/v1/products` (List of products - each item matches RawProduct)
 * - `/wc/store/v1/products/{id}` (Single product - matches RawProduct)
 * - `/wc/store/v1/products?parent={id}&type=variation` (List of variations - each item matches RawProduct with type: "variation")
 */

// --- Base Types ---

export type RawProductType =
  | "simple"
  | "variable"
  | "variation"
  | "grouped"
  | "external";

export interface RawCurrency {
  currency_code: string;
  currency_symbol: string;
  currency_minor_unit: number;
  currency_decimal_separator: string;
  currency_thousand_separator: string;
  currency_prefix: string;
  currency_suffix: string;
}

export interface RawPriceRange {
  min_amount: string;
  max_amount: string;
}

export interface RawPrices extends RawCurrency {
  price: string;
  regular_price: string;
  sale_price: string;
  price_range: RawPriceRange | null;
}

export interface RawImage {
  id: number;
  src: string;
  thumbnail: string;
  srcset?: string;
  sizes?: string;
  name?: string;
  alt?: string;
}

export interface RawProductCategoryRef {
  id: number;
  name: string;
  slug: string;
  link: string;
}

export interface RawProductTagRef {
  id: number;
  name: string;
  slug: string;
  link: string;
}

export interface RawProductBrandRef {
  id: number;
  name: string;
  slug: string;
  link: string;
}

export interface RawAttributeTerm {
  id: number;
  name: string;
  slug: string;
}

export interface RawAttribute {
  id: number;
  name: string;
  taxonomy: string | null;
  has_variations: boolean;
  terms: RawAttributeTerm[];
}

export interface RawVariationStub {
  id: number;
  attributes: {
    name: string;
    value: string;
  }[];
}

export interface RawStockAvailability {
  text: string;
  class: string;
}

export interface RawAddToCart {
  text: string;
  description: string;
  url: string;
  single_text: string;
  minimum: number;
  maximum: number;
  multiple_of: number;
}

// --- Extension Sub-Types (Prefixed with Raw) ---

// Corresponds to 'delivery_estimation'
export interface RawDeliveryEstimationExtension {
  min_date: string;
  max_date: string;
  min_days: number;
  max_days: number;
  display_string: string;
}

// Corresponds to 'return_availability'
export interface RawReturnAvailabilityExtension {
  is_returnable: boolean;
  days: number | null;
  display_string: string;
}

// Corresponds to 'buy_x_pay_y_promotion'
export interface RawBuyXPayYExtension {
  is_eligible: boolean;
  buy_qty: number;
  pay_qty: number;
}

// Corresponds to 'enriched_attributes'
export interface RawEnrichedAttributeTerm {
  id: number;
  name: string;
  translated_name?: string;
  slug: string;
  type: "button-color" | "button-text" | "button-image";
  "button-color"?: string;
  "button-text"?: string;
  "button-image"?: {
    id: number;
    src: string;
    thumbnail: string;
  };
}
export interface RawEnrichedAttribute {
  id: number;
  name: string;
  translated_name?: string;
  taxonomy: string;
  has_variations: boolean;
  display_type: "button-color" | "button-text" | "button-image";
  terms: RawEnrichedAttributeTerm[];
}
export interface RawEnrichedAttributes {
  attributes: RawEnrichedAttribute[];
}

// Corresponds to 'variation_attribute_mappings'
export interface RawEnrichedVariationAttribute {
  id: number;
  name: string;
  translated_name?: string;
  value: string;
  taxonomy: string;
  has_variations: boolean;
  display_type: "button-color" | "button-text" | "button-image";
  term: RawEnrichedAttributeTerm;
}
export interface RawVariationAttributeMapping {
  id: number;
  attributes: RawEnrichedVariationAttribute[];
}
export interface RawVariationAttributeMappings {
  items: RawVariationAttributeMapping[];
}

// Corresponds to 'default_variation'
export interface RawDefaultVariationAttributeTerm {
  id: number;
  name: string;
  slug: string;
  translated_name?: string;
}
export interface RawDefaultVariationAttribute {
  id: number;
  name: string;
  translated_name?: string;
  taxonomy: string;
  term: RawDefaultVariationAttributeTerm;
}
export interface RawDefaultVariation {
  id: number;
  sku: string;
  price: string;
  regular_price: string;
  sale_price: string;
  on_sale: boolean;
  stock_status: string;
  is_on_backorder: boolean;
  low_stock_remaining: number | null;
  min_stock: number;
  max_stock: number;
  image?: RawImage;
  attributes: RawDefaultVariationAttribute[];
}

// Corresponds to 'enriched_categories'
export interface RawEnrichedCategory {
  id: number;
  name: string;
  translated_name?: string;
  slug: string;
  link: string;
}
export interface RawEnrichedCategories {
  items: RawEnrichedCategory[];
}

// Corresponds to 'enriched_tags'
export interface RawEnrichedTag {
  id: number;
  name: string;
  translated_name?: string;
  slug: string;
  link: string | boolean;
}
export interface RawEnrichedTagsData {
  items: RawEnrichedTag[];
}

// Corresponds to 'product_translations'
export interface RawProductTranslation {
  name?: string;
  short_description?: string;
  description?: string;
}
export interface RawProductTranslations {
  [languageCode: string]: RawProductTranslation;
}

// Corresponds to 'variation_gallery'
export type RawVariationGalleryItem = RawImage;
export interface RawVariationGallery {
  items: RawVariationGalleryItem[];
}

// Corresponds to 'product_additional_info'
export interface RawProductAdditionalInfo {
  is_virtual?: boolean;
  is_downloadable?: boolean;
  tax_status?: string;
  tax_class?: string;
  weight?: number | null;
  dimensions?: {
    length: number | null;
    width: number | null;
    height: number | null;
  };
  weight_unit?: string;
  dimension_unit?: string;
}

export interface RawExtensions {
  related_products:
    | {
        upsell_ids: number[];
        cross_sell_ids: number[];
      }
    | [];
  enriched_attributes: RawEnrichedAttributes;
  variation_attribute_mappings: RawVariationAttributeMappings | [];
  default_variation: RawDefaultVariation | [];
  enriched_categories: RawEnrichedCategories;
  enriched_tags?: RawEnrichedTagsData;
  product_translations?: RawProductTranslations | [];
  variation_gallery: RawVariationGallery;
  product_additional_info?: RawProductAdditionalInfo;
  delivery_estimation?: RawDeliveryEstimationExtension;
  return_availability?: RawReturnAvailabilityExtension;
  buy_x_pay_y_promotion?: RawBuyXPayYExtension;
}

// --- Main Product Interface (Raw) ---

/**
 * Represents the main product data structure returned directly by the API
 * for endpoints:
 * - `/wc/store/v1/products/{id}` (simple or variable)
 * - Individual items within `/wc/store/v1/products`
 * - Individual items within `/wc/store/v1/products?parent={id}&type=variation`
 */

export interface RawProduct {
  id: number;
  name: string;
  slug: string;
  parent: number;
  type: RawProductType;
  variation: string;
  permalink: string;
  sku: string;
  short_description: string;
  description: string;
  on_sale: boolean;
  prices: RawPrices;
  price_html: string;
  average_rating: string;
  review_count: number;
  images: RawImage[];
  categories: RawProductCategoryRef[];
  tags: RawProductTagRef[];
  brands: RawProductBrandRef[];
  attributes: RawAttribute[];
  variations: RawVariationStub[];
  grouped_products: number[];
  has_options: boolean;
  is_purchasable: boolean;
  is_in_stock: boolean;
  is_on_backorder: boolean;
  low_stock_remaining: number | null;
  stock_availability: RawStockAvailability;
  sold_individually: boolean;
  add_to_cart: RawAddToCart;
  extensions: RawExtensions;
}

// --- API Response Types ---

/**
 * Represents the raw response from the list endpoints:
 * - `/wc/store/v1/products`
 * - `/wc/store/v1/products?parent={id}&type=variation`
 */
export type RawProductsResponse = RawProduct[];

// --- ** TYPES FOR COLLECTION DATA ENDPOINT ** ---

/**
 * Represents the structure of the `price_range` object returned by
 * the `/products/collection-data` endpoint.
 */
export interface RawPriceRangeData {
  min_price: string;
  max_price: string;
  currency_code: string;
  currency_symbol: string;
  currency_minor_unit: number;
  currency_decimal_separator: string;
  currency_thousand_separator: string;
  currency_prefix: string;
  currency_suffix: string;
}

/**
 * Represents the entire raw response from the `/products/collection-data` endpoint.
 */
export interface RawProductsCollectionDataResponse {
  price_range: RawPriceRangeData | null;
  attribute_counts: any[] | null;
  rating_counts: any[] | null;
  stock_status_counts: any[] | null;
  taxonomy_counts: any[] | null;
}
