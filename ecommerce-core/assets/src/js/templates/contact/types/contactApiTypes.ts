export interface ContactFormPayload {
  name: string;
  email: string;
  subject?: string;
  message: string;
  nickname?: string; // Honeypot
  formLoadTimestamp?: number; // Timing guard (camelCase)
}

export interface ContactFormResponse {
  message: string;
}
