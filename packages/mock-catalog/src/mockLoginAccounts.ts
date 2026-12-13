export type MockLoginRole = 'buyer' | 'store_owner' | 'admin' | 'superadmin';

export type MockLoginAccount = {
  id: string;
  name: string;
  email: string;
  password: string;
  role: MockLoginRole;
  managedStoreSlugs: string[];
  dashboardPath: string;
};

export const mockLoginAccounts: readonly MockLoginAccount[] = [
  { id: '00000000-0000-4000-8000-000000000001', name: 'Amara Bello', email: 'buyer@demo.kobbi.test', password: 'KobbiDemo2026!', role: 'buyer', managedStoreSlugs: [], dashboardPath: '/account/dashboard' },
  { id: '00000000-0000-4000-8000-000000000002', name: 'Tunde Akin', email: 'owner@demo.kobbi.test', password: 'KobbiDemo2026!', role: 'store_owner', managedStoreSlugs: ['adire-atelier', 'glow-lagos'], dashboardPath: '/seller/stores/adire-atelier/dashboard' },
  { id: '00000000-0000-4000-8000-000000000003', name: 'Tomi Adewale', email: 'admin@demo.kobbi.test', password: 'KobbiDemo2026!', role: 'admin', managedStoreSlugs: [], dashboardPath: '/administration?demoRole=admin' },
  { id: '00000000-0000-4000-8000-000000000004', name: 'Nneka Obi', email: 'superadmin@demo.kobbi.test', password: 'KobbiDemo2026!', role: 'superadmin', managedStoreSlugs: [], dashboardPath: '/administration?demoRole=superadmin' },
];

export class MockAuthenticationError extends Error {
  constructor() {
    super('The email or password you entered is incorrect.');
    this.name = 'MockAuthenticationError';
  }
}

export function authenticateMockAccount(email: string, password: string): MockLoginAccount {
  const account = mockLoginAccounts.find(candidate => candidate.email === email.trim().toLowerCase() && candidate.password === password);
  if (!account) {
    throw new MockAuthenticationError();
  }
  return { ...account, managedStoreSlugs: [...account.managedStoreSlugs] };
}
