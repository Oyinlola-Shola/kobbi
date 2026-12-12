import type { MobileTokenRequest, RegistrationRequest } from '@kobbi/api-contracts';

export type AuthenticatedSession = { displayName: string; email: string; managedStoreSlugs: string[] };

export type AuthenticationService = {
  signIn: (request: MobileTokenRequest) => Promise<AuthenticatedSession>;
  register: (request: RegistrationRequest) => Promise<void>;
};
