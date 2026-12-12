import { mockSignedInSellerStoreSlugs } from '@kobbi/mock-catalog';
import type { AuthenticationService } from './authenticationService';

function waitFor(delayMilliseconds: number): Promise<void> {
  return new Promise(resolve => setTimeout(resolve, delayMilliseconds));
}

function displayNameFromEmail(email: string): string {
  const localPart = email.split('@')[0] ?? email;
  const firstWord = localPart.split(/[._-]/)[0] ?? localPart;
  return firstWord.charAt(0).toUpperCase() + firstWord.slice(1);
}

export function createMockAuthenticationService(responseDelayMilliseconds = 700): AuthenticationService {
  return {
    signIn: async request => {
      await waitFor(responseDelayMilliseconds);
      return { displayName: displayNameFromEmail(request.email), email: request.email, managedStoreSlugs: mockSignedInSellerStoreSlugs };
    },
    register: async () => {
      await waitFor(responseDelayMilliseconds);
    },
  };
}
