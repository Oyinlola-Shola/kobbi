import { authenticateMockAccount } from '@kobbi/mock-catalog';
import type { AuthenticationService } from './authenticationService';

function waitFor(delayMilliseconds: number): Promise<void> {
  return new Promise(resolve => setTimeout(resolve, delayMilliseconds));
}

export function createMockAuthenticationService(responseDelayMilliseconds = 700): AuthenticationService {
  return {
    signIn: async request => {
      await waitFor(responseDelayMilliseconds);
      const account = authenticateMockAccount(request.email, request.password);
      return { displayName: account.name, email: account.email, managedStoreSlugs: account.managedStoreSlugs, demoRole: account.role };
    },
    register: async () => {
      await waitFor(responseDelayMilliseconds);
    },
  };
}
