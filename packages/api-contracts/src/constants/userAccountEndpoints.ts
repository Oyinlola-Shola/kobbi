import type { UuidString } from "@kobbi/shared-types";

export const userAccountEndpoints = {
  profile: "/users/me",
  addresses: "/users/me/addresses",
  address: (addressId: UuidString) => `/users/me/addresses/${encodeURIComponent(addressId)}`,
  preferences: "/users/me/preferences",
} as const;
