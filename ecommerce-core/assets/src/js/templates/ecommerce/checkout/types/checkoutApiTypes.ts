import type {
  RawPaymentMethod,
  RawAvailablePaymentMethod,
} from "../../../../types/api/wcStoreApi/wcStoreApiCheckoutEndpointsTypes";
import type { TransformedCart } from "../../cart/types/cartApiTypes";
import type { DeliveryEstimation } from "../../product/types/productApiTypes";

export interface TransformedPaymentMethod extends RawPaymentMethod {}

export interface TransformedPaymentResult {
  payment_status: string;
  // Transformed from array to Record for easy access
  paymentDetails: Record<string, any>;
  redirectUrl: string;
}

/**
 * Transformed Legal Agreements Data (camelCase)
 */
export interface TransformedLegalAgreements {
  agreed: boolean;
  templates: {
    preliminaryInfo: string;
    distanceSalesAgreement: string;
  };
  sellerInfo: {
    name: string;
    address: string;
    phone: string;
    email: string;
    mersis: string;
  };
}

export interface TransformedMailingConsent {
  subscribed: boolean;
}

export interface TransformedCheckoutData {
  orderId: number;
  status: string;
  orderKey: string;
  customerNote: string;
  customerId: number;
  billingAddress: TransformedCart["billingAddress"];
  shippingAddress: TransformedCart["shippingAddress"];
  paymentMethod: string;
  paymentResult: TransformedPaymentResult | null;
  updatedCart?: TransformedCart;
  additionalFields?: Record<string, any>;
  extensions?: Record<string, any>;
  /** Custom: List of payment methods with icons/descriptions */
  availablePaymentMethods?: RawAvailablePaymentMethod[];
  /** Custom: Legal contract templates and seller info (Transformed) */
  legalAgreements?: TransformedLegalAgreements;
  /** Custom: Delivery estimation for the entire checkout order */
  deliveryEstimation?: DeliveryEstimation;
  /** Custom: User consent for newsletter/marketing emails */
  mailingConsent?: TransformedMailingConsent;
}
