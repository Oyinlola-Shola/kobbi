import { administrationPermissions } from '@kobbi/api-contracts';
import type { ActivityEvent, AdministratorAccount, AdministratorManagementApi, AdministratorRole, AdministrationPermission, CreateAdministratorRequest } from '@kobbi/api-contracts';
import { CommunicationAccessError } from './mockCommunicationApi';
import { demoCommunicationActors } from './communicationSeed';

function copyAdministrator(account: AdministratorAccount): AdministratorAccount {
  return { ...account, permissions: [...account.permissions] };
}

export function createMockAdministratorManagementApi(role: AdministratorRole = 'superadmin'): AdministratorManagementApi {
  const administrators: AdministratorAccount[] = [
    { id: demoCommunicationActors.superadmin.id, displayName: demoCommunicationActors.superadmin.displayName, email: 'superadmin@example.test', role: 'superadmin', permissions: [...administrationPermissions] },
    { id: demoCommunicationActors.admin.id, displayName: demoCommunicationActors.admin.displayName, email: 'support@example.test', role: 'admin', permissions: [...(demoCommunicationActors.admin.permissions ?? [])] },
  ];
  const matchingActor = administrators.find(account => account.role === role);
  if (!matchingActor) {
    throw new Error('The demo administrator is missing.');
  }
  const actor: AdministratorAccount = matchingActor;
  const audit: ActivityEvent[] = [];

  function recordAction(action: string, subject: string, outcome: ActivityEvent['outcome'] = 'success') {
    audit.push({ id: `demo-admin-audit-${audit.length + 1}`, actorId: actor.id, actorName: actor.displayName, action, subject, occurredAt: new Date().toISOString(), outcome });
  }

  function requireSuperadmin() {
    if (actor.role !== 'superadmin') {
      recordAction('administrators.access_denied', 'Administrator management', 'denied');
      throw new CommunicationAccessError(403, 'Only a superadmin can create administrators or grant permissions.');
    }
  }

  function validatePermissions(permissions: AdministrationPermission[]) {
    if (permissions.some(permission => !administrationPermissions.includes(permission))) {
      throw new CommunicationAccessError(422, 'Select only grantable administrator permissions.');
    }
    return [...new Set(permissions)];
  }

  async function createAdministrator(request: CreateAdministratorRequest) {
    requireSuperadmin();
    const displayName = request.displayName.trim();
    const email = request.email.trim().toLowerCase();
    if (!displayName || displayName.length > 100 || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
      throw new CommunicationAccessError(422, 'Enter an administrator name and a valid email address.');
    }
    if (administrators.some(account => account.email === email)) {
      throw new CommunicationAccessError(409, 'An administrator with this email already exists.');
    }
    const account: AdministratorAccount = {
      id: `demo-admin-${administrators.length + 1}`,
      displayName,
      email,
      role: 'admin',
      permissions: validatePermissions(request.permissions),
    };
    administrators.push(account);
    recordAction('administrator.created', `${account.displayName}: ${account.permissions.join(', ') || 'No permissions'}`);
    return copyAdministrator(account);
  }

  return {
    getAccess: async () => ({ actor: copyAdministrator(actor), canManageAdministrators: role === 'superadmin', grantablePermissions: role === 'superadmin' ? [...administrationPermissions] : [] }),
    listAdministrators: async () => {
      requireSuperadmin();
      return administrators.map(copyAdministrator);
    },
    createAdministrator,
    updateAdministratorPermissions: async (administratorId, permissions) => {
      requireSuperadmin();
      const account = administrators.find(item => item.id === administratorId);
      if (!account) {
        throw new CommunicationAccessError(404, 'Administrator not found.');
      }
      if (account.role === 'superadmin') {
        throw new CommunicationAccessError(403, 'Superadmin access cannot be changed through administrator grants.');
      }
      account.permissions = validatePermissions(permissions);
      recordAction('administrator.permissions_updated', `${account.displayName}: ${account.permissions.join(', ') || 'No permissions'}`);
      return copyAdministrator(account);
    },
    getAuditLog: async () => audit.slice().reverse().map(event => ({ ...event })),
  };
}
