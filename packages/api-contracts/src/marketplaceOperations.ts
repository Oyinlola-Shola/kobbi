import type { IsoDateTimeString, MinorCurrencyAmount, UuidString } from "@kobbi/shared-types";

export type StorePermission =
  | "settings.manage"
  | "members.manage"
  | "roles.manage"
  | "products.manage"
  | "collections.manage"
  | "shipping.manage"
  | "inventory.manage"
  | "messages.manage"
  | "finance.view"
  | "finance.manage"
  | "finance.withdraw";

export type StoreSettings = {
  id: UuidString;
  name: string;
  slug: string;
  description: string | null;
  supportEmail: string | null;
  timezone: string;
};

export type StoreSettingsInput = {
  name?: string;
  description?: string | null;
  support_email?: string | null;
  timezone?: string;
};

export type StoreRole = {
  id: UuidString;
  name: string;
  permissions: StorePermission[];
};

export type StoreMember = {
  id: UuidString;
  userId: UuidString;
  roleId: UuidString | null;
  role: "owner" | "manager";
  status: "active" | "inactive";
};

export type BuyerCartItem = {
  id: UuidString;
  variantId: UuidString;
  quantity: number;
  available: boolean;
  priceChanged: boolean;
  price: MinorCurrencyAmount | null;
};

export type BuyerCart = {
  id: UuidString;
  storeId: UuidString;
  items: BuyerCartItem[];
};

export type ProductQuestion = {
  id: UuidString;
  productId: UuidString;
  question: string;
  status: "pending" | "approved" | "rejected";
  answer: string | null;
  answeredAt: IsoDateTimeString | null;
  createdAt: IsoDateTimeString;
};

export type StoreWallet = {
  currency: string;
  locked: number;
  withdrawable: number;
  pendingWithdrawals: number;
};

export type StoreLedgerEntry = {
  id: UuidString;
  reference: string;
  accountType: string;
  side: "debit" | "credit";
  amount: MinorCurrencyAmount;
  postedAt: IsoDateTimeString;
};

export type CursorPage<T> = {
  data: T[];
  nextCursor: string | null;
};

export type MarketplaceProductReview = {
  id: UuidString;
  productId: UuidString;
  authorName: string;
  rating: number;
  body: string;
  verifiedPurchase: true;
  createdAt: IsoDateTimeString;
  updatedAt: IsoDateTimeString;
};

export type ProductReviewInput = { rating: number; body: string };

export type MarketplaceOrderStatus =
  | "awaiting_payment"
  | "paid"
  | "dispatched"
  | "delivered"
  | "receipt_confirmed"
  | "cancelled"
  | "expired"
  | "disputed"
  | "refunded";

export type CheckoutInput = {
  cartId: UuidString;
  addressId: UuidString;
  deliveryOptionId: UuidString;
};

export type MarketplaceOrder = {
  id: UuidString;
  storeId: UuidString;
  status: MarketplaceOrderStatus;
  currency: string;
  subtotalMinor: number;
  shippingMinor: number;
  commissionMinor: number;
  totalMinor: number;
  shippingName: string;
  address: Record<string, string | null>;
  expiresAt: IsoDateTimeString;
  createdAt: IsoDateTimeString;
  items: {
    productId: UuidString;
    variantId: UuidString;
    productName: string;
    variantName: string;
    sku: string | null;
    quantity: number;
    unitPrice: MinorCurrencyAmount;
  }[];
};

export type MarketplacePayment = {
  id: UuidString;
  orderId: UuidString;
  status: "initializing" | "initialized" | "uncertain" | "verified" | "failed" | "review";
  redirectUrl: string | null;
};

export type ShippingOption = {
  id: UuidString;
  name: string;
  countryCode: string;
  price: MinorCurrencyAmount;
  active: boolean;
};

export type OrderDelivery = {
  id: UuidString;
  orderId: UuidString;
  storeId: UuidString;
  trackingReference: string | null;
  dispatchedAt: IsoDateTimeString | null;
  deliveredAt: IsoDateTimeString | null;
};

export type StoreVirtualAccount = {
  id: string;
  currency: string;
  accountNumber: string;
  accountName: string;
  bankName: string;
  bankCode: string;
  status: string;
};

export type PlatformEscrowBalanceSnapshot = {
  id: UuidString;
  currency: string;
  heldMinor: number;
  availableMinor: number | null;
  pendingMinor: number | null;
  reserveMinor: number | null;
  status: "covered" | "settling" | "shortfall" | "unavailable";
  createdAt: string;
};
