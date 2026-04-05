import React from "react";

/**
 * =============================================================================
 * HYDRATION SYSTEM TYPES
 * These define the contract for overriding Core components in the Theme.
 * =============================================================================
 */
export type ComponentConfig = {
  /** A function returning a dynamic import of a React component */
  import: () => Promise<{ default: React.ComponentType<any> }>;
  /** If true, the component will be wrapped in a BrowserRouter */
  needsRouter?: boolean;
};

export type ComponentMap = {
  [key: string]: ComponentConfig;
};

/**
 * =============================================================================
 * WORDPRESS / API TYPES
 * =============================================================================
 */

export interface LanguageInfo {
  current: string;
  default: string;
  supported: string[];
  names: { [key: string]: string };
}

export interface PaymentGatewayIds {
  BACS: string;
  CHEQUE: string;
  COD: string;
  PAYPAL: string;
  IYZICO: string;
  PAYTR: string;
  PLUXEE: string;
}

export interface UiSettings {
  productCard: {
    preferDefaultPriceOverRange: boolean;
    [key: string]: any; // For future settings
  };
  productGallery: {
    showNavigation: boolean;
    [key: string]: any;
  };
  [key: string]: any;
}

export interface CommonVariables {
  language: LanguageInfo;
  whatsappNumber?: string;
  siteUrl: string;
  shopUrl: string;
  cartUrl: string;
  checkoutUrl: string;
  myAccountUrl: string;
  loginUrl: string;
  forgotPasswordUrl: string;
  contactUrl: string;
  wishlistUrl: string;
  compareUrl: string;
  membershipAgreementUrl: string;
  orderPageUrl: string;
  rootUrl: string;
  ajaxUrl: string;
  generalNonce: string;
  wpRestApiNonce: string;
  wcStoreApiNonce: string;
  authNonce: string;
  themePath: string;
  wpRestApiBase: string;
  wcRestApiBase: string;
  wcStoreApiBase: string;
  customRestApiBase: string;
  isLoggedIn: boolean;
  paymentGatewayIds: PaymentGatewayIds;
  pluxeeLogoUrl?: string;
  newArrivalsTagId: number;
  enableTckn: boolean;
  popupImage?: string;
  cookieConsent: {
    bannerText: string;
    policyLink: string;
  };
  uiSettings: UiSettings;
}

export interface TrDistrict {
  id: number;
  name: string;
}

export interface TrCityWithDistricts {
  id: number;
  name: string;
  districts: TrDistrict[];
}

export interface CheckoutFlowVariables {
  allowedCountries: { [key: string]: string };
  countryStates: { [countryCode: string]: { [stateCode: string]: string } };
  trDistricts: TrCityWithDistricts[];
}

/**
 * =============================================================================
 * GLOBAL WINDOW AUGMENTATION
 * =============================================================================
 */
declare global {
  interface Window {
    /**
     * The key to your modularity: Allows themes to inject
     * their own components into the core hydration process.
     */
    ThemeComponentOverrides?: ComponentMap;

    /** Injected via wp_localize_script in PHP */
    commonVariables?: CommonVariables;
    checkoutFlowVariables?: CheckoutFlowVariables;

    /** External Analytics */
    gtag?: (...args: any[]) => void;
    fbq?: (...args: any[]) => void;

    /** The Public API exposed by the Core Plugin */
    EcommerceCore: {
      version: string;
      store: any;
      vendors: any;
    };

    /** Vendor Global fallbacks */
    React: typeof React;
    ReactDOM: any;
    iFrameResize?: (options: any, target: string) => void;
  }
}
