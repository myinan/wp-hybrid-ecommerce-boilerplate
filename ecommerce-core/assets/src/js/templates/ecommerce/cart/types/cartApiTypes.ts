import type { RawImage, RawProductType } from "../../../../types";
import type {
  DeliveryEstimation,
  BuyXPayYPromotion,
} from "../../product/types/productApiTypes";

// --- Sub-Types for Transformed Cart ---
export interface TransformedCartItemVariation {
  attribute: string;
  value: string;
}

export interface TransformedQuantityLimits {
  minimum: number;
  maximum: number;
  multipleOf: number;
  editable: boolean;
}

export interface TransformedCartItemTotals {
  lineSubtotal: string;
  lineSubtotalTax: string;
  lineTotal: string;
  lineTotalTax: string;
  // Raw values in minor units
  rawLineSubtotal: string;
  rawLineSubtotalTax: string;
  rawLineTotal: string;
  rawLineTotalTax: string;
  /** Final paid amount for the line including tax (formatted string) */
  lineGrossTotal: string;
  /** Final paid amount for the line including tax (raw integer for logic) */
  rawLineGrossTotal: number;
}

export interface TransformedTaxLine {
  name: string;
  price: string;
  rate: string;
}

export interface TransformedCartTotals {
  totalItems: string;
  totalItemsTax: string;
  totalFees: string;
  totalFeesTax: string;
  totalDiscount: string;
  totalDiscountTax: string;
  totalShipping: string;
  totalShippingTax: string;
  totalPrice: string;
  totalTax: string;
  taxLines: TransformedTaxLine[];
  rawTotalPrice: string;
  rawTotalTax: string;
  // Flags for conditional rendering
  hasFees: boolean;
  hasDiscount: boolean;
  hasTax: boolean;
  shippingStatus: "free" | "pickup" | "paid" | "none";

  // Currency Metadata
  currencyMinorUnit: number;
  currencyDecimalSeparator: string;
  currencyThousandSeparator: string;
  currencyPrefix: string;
  currencySuffix: string;
}

export interface TransformedAddress {
  firstName: string;
  lastName: string;
  company: string;
  address1: string;
  address2: string;
  city: string;
  state: string;
  postcode: string;
  country: string;
  email?: string;
  phone?: string;
  // --- Extra Fields for Turkish Billing ---
  customerType?: "individual" | "corporate";
  tckn?: string;
  vkn?: string;
}

export interface TransformedShippingRate {
  rateId: string;
  name: string;
  description: string;
  deliveryTime: string;
  price: string;
  taxes: string;
  methodId: string;
  selected: boolean;
}

export interface TransformedCartCouponTotals {
  /** The formatted total discount amount (excluding tax). */
  totalDiscount: string;
  /** The formatted tax portion of the total discount. */
  totalDiscountTax: string;
  /** The final, formatted discount amount to display. */
  displayDiscount: string;
}

export interface TransformedCartCoupon {
  code: string;
  discountType: string;
  totals: TransformedCartCouponTotals;
}

export interface TransformedFirstPurchasePromotion {
  isActive: boolean;
  percentage: number;
  isUserEligible: boolean;
  isGuest: boolean;
  promoText: string;
}

// --- Main Transformed Types ---

export interface TransformedCartItem {
  // --- 1. Core Identification ---
  key: string;
  id: number;
  parentId: number;
  type: RawProductType;
  name: string;
  permalink: string;
  sku: string;

  // --- 2. Descriptive Content ---
  images: RawImage[];
  variation: TransformedCartItemVariation[];
  shortDescription: string;
  description: string;

  // --- 3. Quantity & Limits ---
  quantity: number;
  quantityLimits: TransformedQuantityLimits;

  // --- 4. Pricing & Totals ---
  price: string;
  regularPrice: string;
  salePrice: string;

  /**
   * The visual price to display to the user.
   * Represents the Catalog Sale Price (if on sale) or Regular Price.
   * Ignores cart-level averaging/discounts.
   */
  catalogPrice: string;

  rawPrice: string;
  rawRegularPrice: string;
  rawSalePrice: string;
  totals: TransformedCartItemTotals;

  // --- 5. Calculated Totals (Standard Price * Qty) ---
  calculatedLineTotal: string;
  formattedCalculatedLineTotal: string;

  // --- 6. Extensions ---
  /**
   * Promotion data if the item is eligible for "Buy X Pay Y".
   */
  promotion?: BuyXPayYPromotion;
}

export interface TransformedCart {
  // --- 0. Core Meta ---
  currencyCode: string;

  // --- 1. Cart Contents ---
  items: TransformedCartItem[];
  itemsCount: number;
  itemsWeight: number;

  // --- 2. Cart Totals & Pricing ---
  totals: TransformedCartTotals;

  // --- 3. Applied Discounts & Fees ---
  coupons: TransformedCartCoupon[];
  fees: any[];

  // --- 4. Shipping & Address Information ---
  shippingAddress: TransformedAddress;
  billingAddress: TransformedAddress;
  needsShipping: boolean;
  hasCalculatedShipping: boolean;
  shippingRates: TransformedShippingRate[];
  /** Indicates if a free shipping method is currently available for the cart. */
  isFreeShippingAvailable: boolean;
  /** The condition required to activate free shipping. */
  freeShippingRequirement:
    | "min_amount"
    | "coupon"
    | "either"
    | "both"
    | "none"
    | "not_configured";
  /** Indicates if a valid free shipping coupon is currently applied to the cart. */
  hasFreeShippingCoupon: boolean;
  /** Indicates if the cart subtotal has met the minimum amount for free shipping. */
  hasMetMinAmount: boolean;
  /** The free shipping threshold as a raw number (major units), for calculations. Null if not applicable. */
  freeShippingThreshold: number | null;
  /** The free shipping threshold as a formatted string for display. Null if not applicable. */
  formattedFreeShippingThreshold: string | null;
  /** The remaining amount needed to reach free shipping, as a raw number (major units). Null if not applicable or if already met. */
  amountNeededForFreeShipping: number | null;
  /** The remaining amount needed, as a formatted string for display. Null if not applicable or if already met. */
  formattedAmountNeededForFreeShipping: string | null;

  // --- 5. Payment & Status ---
  needsPayment: boolean;
  errors: any[];

  // --- 6. Related Data ---
  crossSellIds: number[];

  // --- 7. Custom Extensions ---
  deliveryEstimation?: DeliveryEstimation;
  returnAvailability?: {
    isReturnable: boolean;
    days: number | null;
    displayString: string;
  };
  firstPurchasePromotion?: TransformedFirstPurchasePromotion;
}

// --- API Payload Types ---

export interface UpdateCustomerPayload {
  shipping_address?: Partial<TransformedAddress>;
  billing_address?: Partial<TransformedAddress>;
  extensions?: {
    additional_billing_info?: {
      customer_type?: "individual" | "corporate";
      tckn?: string;
      vkn?: string;
    };
  };
}
