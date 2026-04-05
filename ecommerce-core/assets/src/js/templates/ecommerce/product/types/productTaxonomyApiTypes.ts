/**
 * Types for taxonomy-related API responses and transformations.
 *
 * Note: Product categories are now handled via a custom hierarchical tree endpoint,
 * while tags and brands continue to use the standard WordPress REST structure.
 */

/**
 * Represents a single node in the transformed product category tree.
 * This structure is recursive, allowing for infinite nesting levels.
 * Properties are transformed to camelCase for frontend consistency.
 */
export interface CategoryNode {
  id: number;
  parent: number;
  name: string;
  slug: string;
  description: string;
  count: number;
  link: string;
  menuOrder: number; // Transformed from backend 'menu_order'
  children: CategoryNode[];
  // UI Extensions
  image?: string; // Offcanvas background for L1, standard thumbnail for others
  showcase?: {
    image: { url: string; alt: string };
    link: string;
    title: string;
  }[];
}

/**
 * Interface for the result object returned by the custom categories tree query.
 */
export type GetCategoriesResult = CategoryNode[];

/**
 * Interface for the transformed WordPress REST API tag data.
 */
export interface TransformedWPTag {
  id: number;
  name: string;
  slug: string;
  count: number;
  description: string;
  link: string;
  taxonomy: "product_tag";
}

/**
 * Type for the keyed object holding tags indexed by their ID.
 */
export type WPTagsById = Record<number, TransformedWPTag>;

/**
 * Interface for the result object returned by the WordPress REST API tags endpoint.
 */
export interface GetWPTagsResult {
  tags: WPTagsById;
}

// --- Brand Types ---

/**
 * Represents a transformed brand object for frontend use.
 */
export interface TransformedWPBrand {
  id: number;
  name: string;
  slug: string;
  parent: number;
  count: number;
  description: string;
  taxonomy: "product_brand";
}

/**
 * Type for the state object holding brands keyed by their ID.
 */
export interface WPBrandsById {
  [id: number]: TransformedWPBrand;
}

/**
 * Result structure for the getBrands endpoint.
 */
export interface GetBrandsResult {
  brands: WPBrandsById;
}

// --- Attribute Types ---

/**
 * Transformed attribute term for frontend use.
 */
export interface TransformedWPAttributeTerm {
  id: number;
  name: string; // Final translated name
  slug: string;
  count: number;
  type: "button-color" | "button-text" | "button-image";
  buttonColor?: string;
  buttonImage?: {
    id: number;
    src: string;
    thumbnail: string;
  };
}

/**
 * Transformed attribute for frontend use.
 */
export interface TransformedWPAttribute {
  id: number;
  name: string; // Final translated name
  slug: string; // e.g., "color"
  taxonomy: string; // e.g., "pa_color"
  displayType: "button-color" | "button-text" | "button-image";
  terms: Record<number, TransformedWPAttributeTerm>; // Keyed by term ID
}

/**
 * Result structure for the getAttributes endpoint.
 */
export interface GetAttributesResult {
  attributes: Record<number, TransformedWPAttribute>; // Keyed by attribute ID
}
