import type { IsoDateTimeString, MinorCurrencyAmount, UuidString } from "@kobbi/shared-types";

export type WithdrawalStatus = "requested" | "submitting" | "processing" | "uncertain" | "completed" | "reversed" | "review";

export type StoreWithdrawal = {
  id: UuidString;
  storeId: UuidString;
  status: WithdrawalStatus;
  amount: MinorCurrencyAmount;
  reservedMinor: number;
  feeMinor: number | null;
  createdAt: IsoDateTimeString;
};

export type RequestStoreWithdrawal = {
  amountMinor: number;
  currency: string;
  destinationId: string;
  password: string;
  code?: string | null;
};

export type SettlementStatement = {
  id: UuidString;
  orderId: UuidString;
  storeId: UuidString;
  currency: string;
  grossMinor: number;
  commissionMinor: number;
  processingFeeMinor: number;
  releasedMinor: number;
  ledgerTransactionId: UuidString | null;
  releasedAt: IsoDateTimeString;
};

export type OrderRefund = {
  id: UuidString;
  status: "funding_ready" | "funding_submitted" | "refund_ready" | "refund_submitted" | "completed" | "review";
  amount: MinorCurrencyAmount;
  createdAt: IsoDateTimeString;
};

export const financialWorkflowEndpoints = {
  withdrawals: (storeId: string) => `/stores/${encodeURIComponent(storeId)}/withdrawals`,
  settlements: (storeId: string) => `/stores/${encodeURIComponent(storeId)}/settlements`,
  refunds: (orderId: string) => `/orders/${encodeURIComponent(orderId)}/refunds`,
  administrationWithdrawals: "/administration/withdrawals",
  administrationSettlements: "/administration/settlements",
} as const;
