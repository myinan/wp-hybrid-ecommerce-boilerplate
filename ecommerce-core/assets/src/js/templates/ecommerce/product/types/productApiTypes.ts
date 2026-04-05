import type {
  RawProductType,
  RawImage,
  RawDefaultVariation,
  RawVariationGalleryItem,
} from "../../../../types/index";
import type { OrderByOptions } from "../productSlice";

// --- Query Parameter Types ---

/**
 * Parameters accepted by the getProducts endpoint.
 */
export interface GetProductsParams {
  category?: number[];
  tag?: number[];
  brand?: string[];
  attributes?: { [key: string]: string[] };
  search?: string;
  sku?: string;
  orderby?: OrderByOptions;
  minPrice?: number | null;
  maxPrice?: number | null;
  onSale?: boolean;
  inStock?: boolean;
  featured?: boolean;
  page?: number;
  limit?: number; // Corresponds to 'per_page'
  slug?: string; // For getProductBySlug
  include?: (number | string)[]; // For getRelatedProducts
  parent?: number | string; // For getProductVariations
  type?: RawProductType; // For getProductVariations
}

// --- Transformed Data Structure Types ---

/**
 * Represents the estimated delivery window for a product or an entire order.
 */
export interface DeliveryEstimation {
  minDate: string; // e.g., "15 Oct"
  maxDate: string; // e.g., "18 Oct"
  minDays: number; // e.g., 2
  maxDays: number; // e.g., 5
  displayString: string; // e.g., "15 Oct - 18 Oct"
}

/**
 * Represents the return policy availability for a product.
 */
export interface ReturnAvailability {
  isReturnable: boolean;
  days: number | null;
  displayString: string;
}

export interface BuyXPayYPromotion {
  isEligible: boolean;
  buyQty: number;
  payQty: number;
}

/**
 * Represents an attribute term after transformation, including its final (potentially translated) name.
 */
export interface EnrichedAttributeTermTransformed {
  id: number; // Term ID
  name: string; // Final name (translated or default)
  slug: string;
  type: "button-color" | "button-text" | "button-image";
  buttonColor?: string;
  buttonText?: string; // Value for 'button-text' type (usually same as name)
  buttonImage?: {
    // Value for 'button-image' type
    id: number;
    src: string;
    thumbnail: string;
  };
}

/**
 * Represents a product attribute after transformation, including its final name and transformed terms.
 * This is the structure used within TransformedProduct.enrichedAttributes.
 */
export interface EnrichedAttributeTransformed {
  id: number; // Attribute ID
  name: string; // Final name (translated or default)
  taxonomy: string; // e.g., "pa_color"
  hasVariations: boolean;
  displayType: "button-color" | "button-text" | "button-image";
  terms: EnrichedAttributeTermTransformed[]; // Contains all enriched terms for this attribute
}

/**
 * Represents a specific attribute selection for a single variation.
 * This is a part of the mapping that defines a variation.
 */
export interface VariationAttributeCombination {
  id: number; // Attribute ID
  name: string; // Final name (translated or default)
  value: string; // Selected term SLUG (e.g., "blue")
  taxonomy: string;
  hasVariations: boolean;
  displayType: "button-color" | "button-text" | "button-image";
  term: EnrichedAttributeTermTransformed | undefined;
}

/**
 * Represents an entry that maps a variation ID to its specific attribute combinations.
 */
export interface VariationAttributeMapping {
  id: number; // Variation ID
  attributes: VariationAttributeCombination[]; // The specific attributes that define this variation
}

/**
 * Represents a product category after transformation, including its final name.
 */
export interface TransformedCategory {
  id: number;
  name: string; // Final name (translated or default)
  slug: string;
  link: string;
}

/**
 * Represents a product tag after transformation, including its final name.
 */
export interface TransformedTag {
  id: number;
  name: string; // Final name (translated or default)
  slug: string;
  link: string | boolean;
}

/**
 * Represents a product brand after transformation.
 */
export interface TransformedBrand {
  id: number;
  name: string; // Name directly from RawProductBrandRef
  slug: string;
  link: string; // Link should always be a string now based on RawProductBrandRef
}

/**
 * The primary, transformed structure of a product object used throughout the frontend components.
 * This is used for Simple Products, Variable Products, AND Variations.
 *
 * Properties are ordered logically by domain:
 * 1. Core Identification
 * 2. Descriptive Content (Text & Images)
 * 3. Pricing & Sale Information
 * 4. Inventory & Stock
 * 5. Core Properties & Ratings
 * 6. Physical Properties
 * 7. Taxonomies (Classification)
 * 8. Variation Details (The most complex data, grouped together)
 * 9. Related Data
 * 10. Delivery Information
 */
export interface TransformedProduct {
  // --- 0. Meta ---
  currencyCode: string;

  // --- 1. Core Identification ---
  id: number;
  parentId: number; // ID of the parent product (0 if simple/parent itself)
  name: string; // Final name (translated or default)
  slug: string;
  permalink: string;

  // --- 2. Descriptive Content ---
  images: RawImage[]; // Final array of image objects, potentially re-ordered by default variation
  description: string; // Final long description (translated or default)
  shortDescription: string; // Final short description (translated or default)

  // --- 3. Pricing & Sale Information ---
  price: number | undefined; // Final current price (sale or regular), potentially from default variation
  regularPrice: number | undefined; // Final regular price
  salePrice: number | undefined; // Final sale price
  formattedPrice: string;
  formattedRegularPrice: string;
  formattedSalePrice: string;
  formattedMinPrice?: string;
  formattedMaxPrice?: string;
  priceHtml: string; // Raw price HTML from API for display fallback if needed
  onSale: boolean; // Final on-sale status, potentially from default variation
  salePercentage: number; // The calculated discount percentage

  // --- 4. Inventory & Stock ---
  stockStatus: "instock" | "outofstock" | "onbackorder";
  onBackorder: boolean;
  lowStockRemaining: number | null;
  minStock: number;
  maxStock: number;
  soldIndividually: boolean;

  // --- 5. Core Properties & Ratings ---
  sku: string; // Final SKU, potentially from default variation
  type: RawProductType;
  groupedProductIds: number[];
  averageRating: string;
  addToCartUrl: string; // URL for the add to cart/external link
  addToCartText: string; // Text for the add to cart/external button
  purchasable: boolean; // Indicates if the product has a price and is purchasable

  // --- 6. Physical Properties ---
  virtual: boolean;
  downloadable: boolean;
  weight: number | null;
  dimensions: {
    length: number | null;
    width: number | null;
    height: number | null;
  } | null;
  weightUnit: string;
  dimensionUnit: string;

  // --- 7. Taxonomies (Classification) ---
  brands: TransformedBrand[];
  enrichedCategories: TransformedCategory[];
  enrichedTags: TransformedTag[];

  // --- 8. Variation Details ---
  isVariable: boolean; // Master flag indicating if the following properties are relevant
  hasDefaultVariation: boolean; // Flag if a default variation was found and its data was used
  defaultVariationData: RawDefaultVariation | null; // Raw default variation data for reference
  enrichedAttributes: EnrichedAttributeTransformed[]; // The definitive source for all available attribute options
  variationAttributeMappings: VariationAttributeMapping[]; // Defines which attribute combos map to which variation ID
  variationGallery: RawVariationGalleryItem[]; // Gallery items specific to a variation (usually empty on the parent)

  // --- 9. Related Data ---
  upsellProductIds: number[]; // For specific "You may also like" sections in the future
  crossSellProductIds: number[]; // For specific "Customers also bought" sections in the future

  // --- 10. Extentions ---
  deliveryEstimation?: DeliveryEstimation;
  returnAvailability?: ReturnAvailability;
  promotion?: BuyXPayYPromotion;
}

// --- API Result Types ---

/**
 * Result structure for the getProductsCollectionData endpoint.
 */
export interface ProductsCollectionData {
  minPrice: number;
  maxPrice: number;
  currencySymbol: string;
}

/**
 * Pagination info derived from API response headers.
 */
export interface PaginationInfo {
  totalProducts: number;
  totalPages: number;
}

/**
 * Result structure for the getProducts endpoint.
 */
export interface GetProductsResult {
  products: TransformedProduct[];
  pagination: PaginationInfo;
}

// --- Hook State Types (Using Slug/Taxonomy Key) ---
/**
 * State representing selected attributes: Key is Attribute Taxonomy/Slug (e.g., "pa_color"), Value is Term Slug.
 * e.g., { "pa_color": "blue", "pa_size": "large" }
 */
export interface SelectedAttributes {
  [attributeTaxonomy: string]: string; // Key is taxonomy/slug, value is term slug
}
