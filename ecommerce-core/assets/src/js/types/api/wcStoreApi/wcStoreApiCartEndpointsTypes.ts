/**
 * This file defines the TypeScript types for the RAW JSON responses
 * received directly from the WooCommerce Store API V1 cart endpoints.
 * The structure of this file mirrors the structure of the main cart response object.
 *
 * - `/wc/store/v1/cart`
 * - `/wc/store/v1/cart/*`
 */

import type {
  RawCurrency,
  RawImage,
  RawProductType,
  RawEnrichedAttributes,
  RawProductTranslations,
  RawPriceRange,
  RawDeliveryEstimationExtension,
} from "./wcStoreApiProductsEndpointTypes";
import type { RawWPRestLinks } from "../wpRestApi/wpRestApiTaxonomyEndpointsTypes";
import type { RawAdditionalBillingInfoExtension } from "./wcStoreApiCheckoutEndpointsTypes";

// =============================================================================
// 1. CART ITEM SUB-TYPES
// These types define the nested objects within a single cart item.
// =============================================================================

export interface RawQuantityLimits {
  minimum: number;
  maximum: number;
  multiple_of: number;
  editable: boolean;
}

export interface RawCartItemPrices extends RawCurrency {
  price: string;
  regular_price: string;
  sale_price: string;
  // While usually null for specific cart items, we allow RawPriceRange for robustness
  price_range: RawPriceRange | null;
  raw_prices: {
    precision: number;
    price: string;
    regular_price: string;
    sale_price: string;
  };
}

export interface RawCartItemTotals extends RawCurrency {
  line_subtotal: string;
  line_subtotal_tax: string;
  line_total: string;
  line_total_tax: string;
}

export interface RawCartItemExtensions {
  enriched_attributes?: RawEnrichedAttributes;
  product_translations?: RawProductTranslations | [];
  cart_item_extras?: {
    parent_id: number;
    catalog_price: string;
    promo_eligible: boolean;
    promo_buy: number;
    promo_pay: number;
  };
  [key: string]: any;
}

// =============================================================================
// 2. MAIN CART ITEM TYPE
// This is the primary interface for an item in the `items` array of the cart.
// =============================================================================

export interface RawCartItem {
  key: string;
  id: number;
  type: RawProductType;
  quantity: number;
  quantity_limits: RawQuantityLimits;
  name: string;
  short_description: string;
  description: string;
  sku: string;
  low_stock_remaining: number | null;
  backorders_allowed: boolean;
  show_backorder_badge: boolean;
  sold_individually: boolean;
  permalink: string;
  images: RawImage[];
  variation: {
    raw_attribute: string;
    attribute: string;
    value: string;
  }[];
  item_data: any[];
  prices: RawCartItemPrices;
  totals: RawCartItemTotals;
  catalog_visibility: string;
  extensions: RawCartItemExtensions;
}

// =============================================================================
// 3. CART-LEVEL SUB-TYPES
// These types define the nested objects within the main cart object.
// =============================================================================

export interface RawCartCouponTotals extends RawCurrency {
  total_discount: string;
  total_discount_tax: string;
}

export interface RawCartCoupon {
  code: string;
  discount_type: string;
  totals: RawCartCouponTotals;
  _links?: RawWPRestLinks;
}

export interface RawCartFee {
  id: string;
  name: string;
  total: string;
}

export interface RawTaxLine {
  name: string;
  price: string;
  rate: string;
}

export interface RawCartTotals extends RawCurrency {
  total_items: string;
  total_items_tax: string;
  total_fees: string;
  total_fees_tax: string;
  total_discount: string;
  total_discount_tax: string;
  total_shipping: string | null;
  total_shipping_tax: string | null;
  total_price: string;
  total_tax: string;
  tax_lines: RawTaxLine[];
}

export interface RawCartAddress {
  first_name: string;
  last_name: string;
  company: string;
  address_1: string;
  address_2: string;
  city: string;
  state: string;
  postcode: string;
  country: string;
  email?: string; // Only on billing address
  phone?: string;
}

export interface RawShippingRate {
  rate_id: string;
  name: string;
  description: string;
  delivery_time: string;
  price: string;
  taxes: string;
  instance_id: number;
  method_id: string;
  meta_data: { key: string; value: string }[];
  selected: boolean;
  // Currency fields are present in the rates array as well
  currency_code: string;
  currency_symbol: string;
  currency_minor_unit: number;
  currency_decimal_separator: string;
  currency_thousand_separator: string;
  currency_prefix: string;
  currency_suffix: string;
}

export interface RawShippingRatePackage {
  package_id: number;
  name: string;
  destination: Omit<
    RawCartAddress,
    "email" | "phone" | "first_name" | "last_name" | "company"
  >;
  items: { key: string; name: string; quantity: number }[];
  shipping_rates: RawShippingRate[];
}

export interface RawCartError {
  code: string;
  message: string;
  data: {
    status: number;
    cart?: RawCart;
  };
}

// --- Interface for our free shipping threshold extension ---
export interface RawFreeShippingThresholdExtension {
  is_free_shipping_available: boolean;
  requirement:
    | "min_amount"
    | "coupon"
    | "either"
    | "both"
    | "none"
    | "not_configured";
  has_free_shipping_coupon: boolean;
  has_met_min_amount: boolean;
  threshold: number | null;
  amount_needed: number | null;
}

export interface RawFirstPurchasePromotionExtension {
  is_active: boolean;
  percentage: number;
  is_user_eligible: boolean;
  is_guest: boolean;
  promo_text: string;
}

export interface RawCartExtensions {
  free_shipping_threshold?: RawFreeShippingThresholdExtension;
  additional_billing_info?: RawAdditionalBillingInfoExtension;
  delivery_estimation?: RawDeliveryEstimationExtension;
  first_purchase_promotion?: RawFirstPurchasePromotionExtension;
  [key: string]: any;
}

// =============================================================================
// 4. MAIN CART RESPONSE TYPE
// This is the top-level interface for the entire response from `/cart`.
// =============================================================================

export interface RawCart {
  items: RawCartItem[];
  coupons: RawCartCoupon[];
  fees: RawCartFee[];
  totals: RawCartTotals;
  shipping_address: RawCartAddress;
  billing_address: RawCartAddress;
  needs_payment: boolean;
  needs_shipping: boolean;
  payment_requirements: string[];
  has_calculated_shipping: boolean;
  shipping_rates: RawShippingRatePackage[];
  items_count: number;
  items_weight: number;
  /**
   * MODIFIED: This is now an array of IDs (numbers), not full product objects.
   * This optimization is handled by the PHP CartResponseOptimizer.
   */
  cross_sells: number[];
  errors: RawCartError[];
  payment_methods: string[];
  extensions: RawCartExtensions;
}
