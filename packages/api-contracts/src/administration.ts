export const administrationPermissions = [
  'users.view',
  'stores.view',
  'moderation.manage',
  'support.reply',
  'disputes.resolve',
  'finance.view',
  'audit.view',
] as const;

export type AdministrationPermission = typeof administrationPermissions[number];
export type AdministratorRole = 'admin' | 'superadmin';

export type AdministratorAccount = {
  id: string;
  displayName: string;
  email: string;
  role: AdministratorRole;
  permissions: AdministrationPermission[];
};

export type CreateAdministratorRequest = {
  displayName: string;
  email: string;
  permissions: AdministrationPermission[];
};

export type AdministrationAccess = {
  actor: AdministratorAccount;
  canManageAdministrators: boolean;
  grantablePermissions: AdministrationPermission[];
};

export interface AdministratorManagementApi {
  getAccess(): Promise<AdministrationAccess>;
  listAdministrators(): Promise<AdministratorAccount[]>;
  createAdministrator(request: CreateAdministratorRequest): Promise<AdministratorAccount>;
  updateAdministratorPermissions(administratorId: string, permissions: AdministrationPermission[]): Promise<AdministratorAccount>;
  getAuditLog(): Promise<ActivityEvent[]>;
}

export const administratorEndpoints = {
  access: '/administration/access',
  accounts: '/administration/administrators',
  audit: '/administration/audit-logs?scope=administrators',
  permissions: (administratorId: string) => `/administration/administrators/${encodeURIComponent(administratorId)}/permissions`,
} as const;
import type { ActivityEvent } from './communication';

