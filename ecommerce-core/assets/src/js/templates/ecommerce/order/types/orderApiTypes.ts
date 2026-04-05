import type { TransformedCart } from "../../cart/types/cartApiTypes";

export interface BacsAccountDetails {
  account_name: string;
  account_number: string;
  bank_name: string;
  sort_code: string;
  iban: string;
  bic: string;
}

export interface PaymentMethodInfo {
  methodId: string;
  title: string;
  instructions: string;
  accountDetails: BacsAccountDetails[];
}

export interface LegalAgreementsSnapshot {
  preliminaryHtml: string;
  salesHtml: string;
}

/**
 * The transformed order object, ready for use in UI components.
 * This interface inherits all cart properties (totals, items, addresses, deliveryEstimation)
 * and adds order-specific metadata.
 */
export interface TransformedOrder extends TransformedCart {
  id: number;
  status: string;
  orderNumber: string;
  dateCreated: string;
  customerNote: string;
  paymentMethodInfo: PaymentMethodInfo;
  legalAgreementsSnapshot?: LegalAgreementsSnapshot;
}
