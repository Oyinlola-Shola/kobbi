import type { IsoDateTimeString, UuidString } from "@kobbi/shared-types";
import type { AuthenticatedUser } from "./users";
import type { UserDisplayTheme } from "./enums";

export type UpdateUserProfileRequest = { name?: string; email?: string };

export type CreateUserAddressRequest = {
  recipientName: string;
  phoneNumber?: string | null;
  addressLine1: string;
  addressLine2?: string | null;
  city: string;
  region?: string | null;
  postalCode?: string | null;
  countryCode: string;
};

export type UpdateUserAddressRequest = Partial<CreateUserAddressRequest>;

export type UserAddress = {
  id: UuidString;
  recipientName: string;
  phoneNumber: string | null;
  addressLine1: string;
  addressLine2: string | null;
  city: string;
  region: string | null;
  postalCode: string | null;
  countryCode: string;
  createdAt: IsoDateTimeString | null;
};

export type UserAddressPage = {
  data: UserAddress[];
  meta: {
    pagination: { perPage: number; nextCursor: string | null; previousCursor: string | null };
  };
};

export type UserPreferences = {
  language: string;
  displayTheme: UserDisplayTheme;
  emailNotifications: boolean;
  pushNotifications: boolean;
};

export type UpdateUserPreferencesRequest = Partial<UserPreferences>;

export interface UserAccountApi {
  updateUserProfile(request: UpdateUserProfileRequest): Promise<AuthenticatedUser>;
  listUserAddresses(query?: { perPage?: number; cursor?: string }): Promise<UserAddressPage>;
  createUserAddress(request: CreateUserAddressRequest): Promise<UserAddress>;
  updateUserAddress(addressId: UuidString, request: UpdateUserAddressRequest): Promise<UserAddress>;
  deleteUserAddress(addressId: UuidString): Promise<void>;
  getUserPreferences(): Promise<UserPreferences>;
  updateUserPreferences(request: UpdateUserPreferencesRequest): Promise<UserPreferences>;
}
