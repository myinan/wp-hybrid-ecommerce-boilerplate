/**
 * This file defines the TypeScript types for the RAW JSON responses
 * received directly from the WooCommerce Store API V1 checkout endpoints.
 *
 * - `/wc/store/v1/checkout` (GET, PUT, POST)
 */

import type { RawCartAddress, RawCart } from "./wcStoreApiCartEndpointsTypes";
import type { RawDeliveryEstimationExtension } from "./wcStoreApiProductsEndpointTypes";

// =============================================================================
// 1. CHECKOUT SUB-TYPES
// =============================================================================

export interface RawPaymentResult {
  payment_status: string;
  payment_details: any[]; // WooCommerce returns this as an array of {key, value} objects
  redirect_url: string;
}

export interface RawPaymentMethod {
  id: string;
  title: string;
  description: string;
  supports: string[];
}

/**
 * Interface for Turkish Billing Info (TCKN/VKN).
 * This is the source of truth for this type definition.
 */
export interface RawAdditionalBillingInfoExtension {
  customer_type: "individual" | "corporate";
  tckn: string;
  vkn: string;
}

/**
 * Represents the data structure for a single available payment method,
 * as provided by our custom extension.
 */
export interface RawAvailablePaymentMethod {
  id: string;
  title: string;
  description: string;
  instructions?: string;
  icon: string; // HTML string for the icon
  order: number;
}

export interface RawAvailablePaymentMethodsExtension {
  methods: RawAvailablePaymentMethod[];
}

/**
 * Interface for Legal Agreements Templates & Seller Info.
 * Provided by the AgreementsStoreApiExtender.
 */
export interface RawLegalAgreementsExtension {
  agreed: boolean;
  templates: {
    preliminary_info: string;
    distance_sales_agreement: string;
  };
  seller_info: {
    name: string;
    address: string;
    phone: string;
    email: string;
    mersis: string;
  };
}

/**
 * Raw extension structure received from MailingConsentStoreApiExtender.php
 */
export interface RawMailingConsentExtension {
  subscribed: boolean;
}

/**
 * Specific extensions structure for the Checkout endpoint.
 */
export interface RawCheckoutExtensions {
  additional_billing_info?: RawAdditionalBillingInfoExtension;
  available_payment_methods?: RawAvailablePaymentMethodsExtension;
  legal_agreements?: RawLegalAgreementsExtension;
  delivery_estimation?: RawDeliveryEstimationExtension;
  mailing_consent?: RawMailingConsentExtension;
  [key: string]: any;
}

// =============================================================================
// 2. CHECKOUT RESPONSE TYPE (GET, PUT, POST)
// This matches the response from all checkout operations.
// =============================================================================

export interface RawCheckoutResponse {
  order_id: number;
  order_number: string;
  status: string; // e.g., "checkout-draft", "pending", "processing", "on-hold", "completed"
  order_key: string;
  customer_note: string;
  customer_id: number;
  billing_address: RawCartAddress;
  shipping_address: RawCartAddress;
  payment_method: string;
  payment_result: RawPaymentResult | null;
  additional_fields: Record<string, any>;
  /**
   * Extensions data, including our custom billing info and available payment methods.
   */
  extensions: RawCheckoutExtensions;
  // When __experimental_calc_totals=true is sent (PUT), this contains the recalculated cart.
  // In GET requests, it is usually null.
  __experimentalCart?: RawCart | null;
}

// =============================================================================
// 3. PAYLOAD TYPES (REQUESTS)
// =============================================================================

/**
 * Payload for PUT /wc/store/v1/checkout
 * Used to update checkout fields (like comments) or payment method before processing.
 */
export interface UpdateCheckoutPayload {
  billing_address?: Partial<RawCartAddress>;
  shipping_address?: Partial<RawCartAddress>;
  additional_fields?: Record<string, any>;
  payment_method?: string;
  customer_note?: string; // Standard key
  order_notes?: string; // Required ONLY for PUT requests in Store API
  extensions?: Record<string, any>;
}

/**
 * Payload for POST /wc/store/v1/checkout
 * Used to process the order and payment.
 */
export interface ProcessCheckoutPayload {
  billing_address: RawCartAddress;
  shipping_address: RawCartAddress;
  customer_note?: string; // Only standard key needed here
  create_account?: boolean;
  payment_method: string;
  payment_data?: Array<{ key: string; value: any }>;
  extensions?: Record<string, any>;
  customer_password?: string;
}
