export const storePermissions = [
  "products.view",
  "products.manage",
  "inventory.manage",
  "orders.view",
  "orders.manage",
  "deliveries.manage",
  "finance.view",
  "finance.manage",
  "finance.withdraw",
  "advertising.manage",
  "members.manage",
  "settings.manage",
] as const;

export type StorePermission = (typeof storePermissions)[number];
