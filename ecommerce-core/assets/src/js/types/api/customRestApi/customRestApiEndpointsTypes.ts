/**
 * This file defines the TypeScript contracts (Requests & Responses)
 * for the theme's Custom REST API endpoints.
 *
 * Namespace: /ecommerce-app/v1/
 */

import type { RawCartAddress } from "../wcStoreApi/wcStoreApiCartEndpointsTypes";
import type { RawAdditionalBillingInfoExtension } from "../wcStoreApi/wcStoreApiCheckoutEndpointsTypes";

// =============================================================================
// 1. ENRICHED ATTRIBUTES
// Endpoint: GET /ecommerce-app/v1/product_attributes
// Description: Returns a list of product attributes with enriched data (colors, images).
// =============================================================================

/**
 * Query Parameters accepted by the product_attributes endpoint.
 */
export interface GetAttributesParams {
  // Currently, this endpoint accepts no specific parameters,
  // but this interface acts as a placeholder for future filtering (e.g., ?hide_empty=true).
  [key: string]: any;
}

/**
 * Represents a raw attribute term from our custom endpoint.
 */
export interface RawWPRestAttributeTerm {
  id: number;
  name: string;
  slug: string;
  count: number;
  translated_name?: string;
  type: "button-color" | "button-text" | "button-image";
  "button-color"?: string;
  "button-image"?: {
    id: number;
    src: string;
    thumbnail: string;
  };
}

/**
 * Represents a raw product attribute from our custom endpoint.
 */
export interface RawWPRestAttribute {
  id: number;
  name: string;
  translated_name?: string;
  slug: string;
  taxonomy: string;
  display_type: "button-color" | "button-text" | "button-image";
  terms: RawWPRestAttributeTerm[];
}

/**
 * The full response array for the product_attributes endpoint.
 */
export type RawWPRestAttributesResponse = RawWPRestAttribute[];

// =============================================================================
// 2. PRODUCT BATCH DATA
// Endpoint: GET /ecommerce-app/v1/products/batch?include=1,2,3
// Description: Returns standard Store API product objects for specific IDs.
// Response Type: RawProduct[] (Imported directly where needed)
// =============================================================================

// =============================================================================
// 3. FEATURED CONTENT IDS
// Endpoint: GET /ecommerce-app/v1/featured-ids
// Description: Returns IDs for featured products, categories, and tags.
// =============================================================================

export interface RawFeaturedContentIds {
  product_ids: number[];
  category_ids: number[];
  tag_ids: number[];
}

// =============================================================================
// 4. USER PROFILE
// Endpoint: GET /ecommerce-app/v1/user/profile
// =============================================================================

export interface RawOrderSummary {
  id: number;
  order_number: string;
  order_key: string;
  status: string;
  date_created: string;
  total: string;
  item_count: number;
  currency: string;
}

export interface RawUserProfile {
  id: number;
  first_name: string;
  last_name: string;
  email: string;
  display_name: string;

  // Standard WC Address Objects (snake_case)
  // We reuse the type from the Cart/Checkout API since the structure is identical (WooCommerce standard)
  billing_address: RawCartAddress;
  shipping_address: RawCartAddress;

  // Our custom fields returned separately (snake_case)
  additional_billing_info: RawAdditionalBillingInfoExtension;

  // Orders array (already formatted in PHP)
  orders: RawOrderSummary[];
}

// =============================================================================
// 5. PRODUCT CATEGORIES TREE (Unified)
// Endpoint: GET /ecommerce-app/v1/categories/tree
// Description: Returns a recursive tree of all categories with translations,
// menu order, and UI extensions (images/showcase).
// Replaces the old Mega Menu specific endpoint.
// =============================================================================

export interface RawCategoryTreeShowcaseItem {
  image: {
    url: string;
    alt: string;
  };
  link: string;
  title: string;
}

/**
 * Represents a single node in the hierarchical product category tree.
 * This structure is pre-built, sorted, and translated by the backend.
 */
export interface RawCategoryTreeNode {
  id: number;
  parent: number;
  name: string;
  slug: string;
  description: string;
  count: number;
  link: string;
  menu_order: number;
  children: RawCategoryTreeNode[];
  // UI Extensions (Available for L1 nodes, empty for others)
  image?: string;
  showcase?: RawCategoryTreeShowcaseItem[];
}

/**
 * The full response array for the categories tree endpoint.
 */
export type RawCategoryTreeResponse = RawCategoryTreeNode[];

// =============================================================================
// 6. CONTACT FORM
// Endpoint: POST /ecommerce-app/v1/forms/contact
// =============================================================================

export interface RawContactFormPayload {
  name: string;
  email: string;
  subject?: string;
  message: string;
  nickname?: string; // Honeypot field
  form_load_timestamp?: number; // Timing guard
}

export interface RawContactFormResponse {
  message: string;
  status: number;
}

// =============================================================================
// 7. FRANCHISE FORM
// Endpoint: POST /ecommerce-app/v1/forms/franchise
// =============================================================================

export interface RawFranchiseFormPayload {
  name: string;
  surname: string;
  email: string;
  phone: string;
  city: string;
  district: string;
  message?: string;
  nickname?: string; // Honeypot field
  form_load_timestamp?: number; // Timing guard
}

export interface RawFranchiseFormResponse {
  message: string;
  status: number;
}

// =============================================================================
// 8. CATALOGUE FORM
// Endpoint: POST /ecommerce-app/v1/forms/catalogue
// =============================================================================

export interface RawCatalogueFormPayload {
  name: string;
  surname: string;
  email: string;
  phone: string;
  company?: string;
  occupation?: string;
  nickname?: string; // Honeypot field
  form_load_timestamp?: number; // Timing guard
}

export interface RawCatalogueFormResponse {
  message: string;
  status: number;
}

// =============================================================================
// 9. STOCK NOTIFICATION
// Endpoint: POST /ecommerce-app/v1/stock-notification/subscribe
// =============================================================================

export interface RawStockNotificationPayload {
  email: string;
  product_id: number;
  variation_id?: number;
  nickname?: string; // Honeypot
  form_load_timestamp?: number; // Timing guard
}

export interface RawStockNotificationResponse {
  message: string;
  status: number;
}
