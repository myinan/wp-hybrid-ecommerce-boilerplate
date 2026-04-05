export interface CatalogueFormPayload {
  name: string;
  surname: string;
  email: string;
  phone: string;
  company?: string;
  occupation?: string;
  nickname?: string; // Honeypot
  formLoadTimestamp?: number; // Timing guard
}

export interface CatalogueFormResponse {
  message: string;
}
