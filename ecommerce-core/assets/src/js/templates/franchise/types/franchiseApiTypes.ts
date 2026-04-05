export interface FranchiseFormPayload {
  name: string;
  surname: string;
  email: string;
  phone: string;
  city: string;
  district: string;
  message?: string;
  nickname?: string; // Honeypot
  formLoadTimestamp?: number;
}

export interface FranchiseFormResponse {
  message: string;
}
