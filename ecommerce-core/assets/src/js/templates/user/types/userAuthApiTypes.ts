// =============================================================================
// TRANSFORMED UI TYPES (Camel Case - For React Components)
// =============================================================================

import type { TransformedAddress } from "../../ecommerce/cart/types/cartApiTypes";

export interface OrderSummary {
  id: number;
  orderNumber: string;
  orderKey: string;
  status: string;
  date: string;
  total: string;
  itemCount: number;
  currency: string;
}

export interface UserProfile {
  id: number;
  firstName: string;
  lastName: string;
  email: string;
  displayName: string;
  // Reusing the exact same interface used in Checkout/Cart!
  billingAddress: TransformedAddress;
  shippingAddress: TransformedAddress;
  // New orders array
  orders: OrderSummary[];
}

// =============================================================================
// AUTH & MUTATION PAYLOAD TYPES
// =============================================================================

/**
 * Defines the shape of security/anti-bot fields sent with auth requests.
 */
export interface AuthSecurityPayload {
  nickname?: string;
  form_load_timestamp?: number;
}

export interface LoginPayload {
  username: string;
  password: string;
  remember: boolean;
}

export interface RegisterPayload {
  email: string;
  password: string;
  username?: string;
  marketing_optin?: boolean;
}

export interface AuthResponse {
  message: string;
  nonce?: string; // Fresh nonce from backend
}

export interface UpdateProfilePayload {
  first_name?: string;
  last_name?: string;
  display_name?: string;
  email?: string;
  password_current?: string;
  password_new?: string;

  // Nested objects for addresses (snake_case to match backend expectation)
  // We use 'any' or strict partials depending on preference.
  // Since we map manually in the component before sending, 'any' is flexible,
  // but strict typing is safer if we import RawCartAddress.
  billing_address?: any;
  shipping_address?: any;

  additional_billing_info?: {
    customer_type?: "individual" | "corporate";
    tckn?: string;
    vkn?: string;
  };
}

// --- Password Reset Payloads ---

export interface ForgotPasswordPayload {
  email: string;
  lang?: string;
  // Security fields
  nickname?: string;
  form_load_timestamp?: number;
}

export interface ResetPasswordPayload {
  key: string;
  login: string;
  password: string;
}
