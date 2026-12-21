import type { MinorCurrencyAmount, UuidString } from "@kobbi/shared-types";

export type PaymentStatus = "pending" | "verified" | "failed";

export type InitializePaymentRequest = { orderId: UuidString };

export type PaymentStatusResponse = {
  id: UuidString;
  orderId: UuidString;
  status: PaymentStatus;
  amount: MinorCurrencyAmount;
};

export type PaymentCheckout = PaymentStatusResponse & {
  redirectUrl: string;
  expiresAt: string | null;
};

export const paymentEndpoints = {
  initialize: () => "/payments",
  status: (paymentId: UuidString) => "/payments/" + encodeURIComponent(paymentId),
};
