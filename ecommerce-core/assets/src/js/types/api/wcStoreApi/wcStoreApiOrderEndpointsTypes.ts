/**
 * This file defines the TypeScript types for the RAW JSON responses
 * received directly from the WooCommerce Store API V1 order endpoints.
 *
 * - `/wc/store/v1/order/{id}` (GET)
 */

import type {
  RawEnrichedAttributes,
  RawProductTranslations,
  RawDeliveryEstimationExtension,
} from "./wcStoreApiProductsEndpointTypes";

import type {
  RawCartItem,
  RawCartCoupon,
  RawCartFee,
  RawCartTotals,
  RawCartAddress,
  RawCartError,
} from "./wcStoreApiCartEndpointsTypes";

import type { RawAdditionalBillingInfoExtension } from "./wcStoreApiCheckoutEndpointsTypes";

// =============================================================================
// 1. ORDER-SPECIFIC EXTENSIONS
// =============================================================================

export interface RawItemIdsExtension {
  product_id: number;
  variation_id: number;
  parent_id: number;
}

export interface RawBacsAccountDetails {
  account_name: string;
  account_number: string;
  bank_name: string;
  sort_code: string;
  iban: string;
  bic: string;
}

export interface RawPaymentMethodInfo {
  method_id: string;
  title: string;
  instructions: string;
  account_details: RawBacsAccountDetails[];
}

export interface RawLegalAgreementsSnapshotExtension {
  preliminary_html: string;
  sales_html: string;
}

export interface RawAdditionalOrderInfoExtension {
  order_number: string;
  date_created: string;
  customer_note: string;
  payment_method_info: RawPaymentMethodInfo;
}

/**
 * Extensions specific to an order item.
 */
export interface RawOrderItemExtensions {
  item_ids?: RawItemIdsExtension;
  enriched_attributes?: RawEnrichedAttributes;
  product_translations?: RawProductTranslations | [];
  [key: string]: any;
}

/**
 * Extensions specific to the main order object.
 */
export interface RawOrderExtensions {
  additional_order_info?: RawAdditionalOrderInfoExtension;
  additional_billing_info?: RawAdditionalBillingInfoExtension;
  legal_agreements_snapshot?: RawLegalAgreementsSnapshotExtension;
  delivery_estimation?: RawDeliveryEstimationExtension;
  [key: string]: any;
}

// =============================================================================
// 2. ORDER ITEM TYPE
// =============================================================================

export interface RawOrderItem extends Omit<RawCartItem, "extensions"> {
  extensions: RawOrderItemExtensions;
}

// =============================================================================
// 3. MAIN ORDER RESPONSE TYPE
// =============================================================================

export interface RawOrderResponse {
  id: number;
  status: string;
  items: RawOrderItem[];
  coupons: RawCartCoupon[];
  fees: RawCartFee[];
  totals: RawCartTotals;
  shipping_address: RawCartAddress;
  billing_address: RawCartAddress;
  needs_payment: boolean;
  needs_shipping: boolean;
  payment_requirements: string[];
  errors: RawCartError[];
  extensions: RawOrderExtensions;
}
