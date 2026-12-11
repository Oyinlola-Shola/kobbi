export const applicationErrorCodes = [
  "EMAIL_ADDRESS_ALREADY_REGISTERED",
  "PAYMENT_PROVIDER_NOT_CONFIGURED",
  "MONEY_CURRENCY_MISMATCH",
] as const;

export type ApplicationErrorCode = (typeof applicationErrorCodes)[number];
