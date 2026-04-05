/**
 * This file defines the TypeScript types for the RAW JSON responses
 * received directly from the WordPress REST API V2 endpoints used by the theme:
 *
 * - `/wp/v2/product_tag` (List of product tags - matches RawWPRestProductTag)
 * - `/wp/v2/product_brand` (List of product brands - matches RawWPRestBrand)
 *
 * Note: product_cat (categories) is no longer fetched via standard WP REST.
 * Use customRestApiEndpointsTypes for the hierarchical category tree.
 */

// --- Base/Shared Types ---

/**
 * Represents a translation object for taxonomy terms within the WP REST API response.
 * Keys are language codes (e.g., "en"), and values contain translated content.
 */
export interface RawTaxonomyTranslation {
  name: string;
  description?: string;
}

/**
 * Represents the _links.self item in WordPress REST API responses
 */
export interface RawWPRestLinkSelf {
  href: string;
  targetHints?: {
    allow: string[];
  };
}

/**
 * Represents a simple link item in WordPress REST API responses
 */
export interface RawWPRestLinkItem {
  href: string;
  embeddable?: boolean;
}

/**
 * Represents a curie link item in WordPress REST API responses
 */
export interface RawWPRestCurieLink {
  name: string;
  href: string;
  templated: boolean;
}

/**
 * Represents the _links object in WordPress REST API responses
 */
export interface RawWPRestLinks {
  self: RawWPRestLinkSelf[];
  collection: RawWPRestLinkItem[];
  about: RawWPRestLinkItem[];
  up?: RawWPRestLinkItem[]; // Optional parent link
  "wp:post_type"?: RawWPRestLinkItem[]; // Optional link to related posts
  curies: RawWPRestCurieLink[];
  [key: string]: any; // Allow for other potential standard or custom link relations
}

// --- Product Tag Types ---

/**
 * Represents a raw product tag object as returned by the WP REST API
 * Endpoint: `/wp-json/wp/v2/product_tag`
 */
export interface RawWPRestProductTag {
  id: number;
  count: number;
  description: string; // Default language description
  link: string;
  name: string; // Default language name
  slug: string;
  taxonomy: "product_tag"; // Explicitly set
  meta: any[]; // Can be typed more specifically if meta fields are consistently used
  acf: any[]; // Can be typed more specifically if ACF fields are consistently used
  /**
   * Translations for the tag.
   * Contains language codes as keys and translation objects as values.
   * Can be an empty object `{}` if no translations exist or are configured.
   */
  translations?:
    | {
        [languageCode: string]: RawTaxonomyTranslation;
      }
    | Record<string, never>; // Represents an empty object {}
  _links: RawWPRestLinks;
}

/**
 * Represents the raw response from the `/wp-json/wp/v2/product_tag` endpoint.
 * It's an array of RawWPRestProductTag objects.
 */
export type RawWPRestProductTagsResponse = RawWPRestProductTag[];

// --- Product Brand Types ---

/**
 * Represents a raw product brand object as returned by the WP REST API
 * Endpoint: `/wp-json/wp/v2/product_brand`
 * This aligns with the standard WP term structure.
 */
export interface RawWPRestBrand {
  id: number;
  name: string;
  slug: string;
  parent: number;
  description: string;
  link: string;
  taxonomy: "product_brand"; // Explicitly set
  count: number;
  meta: any[]; // Standard WP meta fields
  acf: any[]; // Standard WP ACF fields
  // Note: Translations are not included by default for custom taxonomies like product_brand
  _links: RawWPRestLinks; // Standard WP REST API links
}

/**
 * Represents the raw response from the `/wp-json/wp/v2/product_brand` endpoint.
 * It's an array of RawWPBrand objects.
 */
export type RawWPRestBrandsResponse = RawWPRestBrand[];
