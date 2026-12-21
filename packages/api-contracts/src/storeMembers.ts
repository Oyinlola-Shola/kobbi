import type { IsoDateTimeString, UuidString } from "@kobbi/shared-types";
import type { StorePermission } from "./storePermissions";

export const storeMemberRoles = ["owner", "manager", "inventory_manager", "order_manager", "finance_manager"] as const;

export type StoreMemberRole = (typeof storeMemberRoles)[number];
export type StoreRoleName = string;
export type AssignableStoreMemberRole = StoreRoleName;
export type StoreMemberStatus = "active" | "inactive";
export type StoreRoleDefinition = {
  name: StoreRoleName;
  isSystem: boolean;
  permissions: StorePermission[];
};

export type StoreMember = {
  id: UuidString;
  userId: UuidString;
  name: string;
  email: string;
  role: StoreRoleName;
  status: StoreMemberStatus;
  createdAt: IsoDateTimeString | null;
};

export type StoreMemberInvitation = {
  id: UuidString;
  email: string;
  role: AssignableStoreMemberRole;
  expiresAt: IsoDateTimeString | null;
};

export type InviteStoreMemberRequest = {
  email: string;
  role: AssignableStoreMemberRole;
};

export type StoreRoleWriteRequest = {
  name: string;
  permissions: StorePermission[];
};

export const storeMemberEndpoints = {
  members: (storeId: UuidString) => `/stores/${encodeURIComponent(storeId)}/members`,
  member: (storeId: UuidString, memberId: UuidString) =>
    `/stores/${encodeURIComponent(storeId)}/members/${encodeURIComponent(memberId)}`,
  acceptInvitation: (storeId: UuidString) =>
    `/stores/${encodeURIComponent(storeId)}/members/invitations/accept`,
  roles: (storeId: UuidString) => `/stores/${encodeURIComponent(storeId)}/roles`,
  role: (storeId: UuidString, roleName: StoreRoleName) =>
    `/stores/${encodeURIComponent(storeId)}/roles/${encodeURIComponent(roleName)}`,
} as const;

export interface StoreMembersApi {
  listStoreMembers(storeId: UuidString): Promise<StoreMember[]>;
  listStoreRoles(storeId: UuidString): Promise<StoreRoleDefinition[]>;
  createStoreRole(storeId: UuidString, request: StoreRoleWriteRequest): Promise<StoreRoleDefinition>;
  updateStoreRole(storeId: UuidString, roleName: StoreRoleName, request: StoreRoleWriteRequest): Promise<StoreRoleDefinition>;
  deleteStoreRole(storeId: UuidString, roleName: StoreRoleName): Promise<void>;
  inviteStoreMember(storeId: UuidString, request: InviteStoreMemberRequest): Promise<StoreMemberInvitation>;
  acceptStoreMemberInvitation(storeId: UuidString, token: string): Promise<StoreMember>;
  updateStoreMemberRole(
    storeId: UuidString,
    memberId: UuidString,
    role: AssignableStoreMemberRole,
  ): Promise<StoreMember>;
  removeStoreMember(storeId: UuidString, memberId: UuidString): Promise<void>;
}
