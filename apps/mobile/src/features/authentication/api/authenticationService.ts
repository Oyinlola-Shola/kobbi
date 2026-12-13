import type { MobileTokenRequest, RegistrationRequest } from '@kobbi/api-contracts';
import type { MockLoginRole } from '@kobbi/mock-catalog';

export type AuthenticatedSession = { displayName: string; email: string; managedStoreSlugs: string[]; demoRole?: MockLoginRole };

export type AuthenticationService = {
  signIn: (request: MobileTokenRequest) => Promise<AuthenticatedSession>;
  register: (request: RegistrationRequest) => Promise<void>;
};
