import type { MobileTokenRequest, RegistrationRequest } from '@kobbi/api-contracts';
import { createContext, useCallback, useContext, useMemo, useState, type ReactNode } from 'react';
import type { AuthenticatedSession, AuthenticationService } from '../../features/authentication/api/authenticationService';
import { MissingProviderError } from '../../errors';

type AuthenticationSessionContextValue = {
  session: AuthenticatedSession | null;
  signIn: (request: MobileTokenRequest) => Promise<AuthenticatedSession>;
  register: (request: RegistrationRequest) => Promise<void>;
  signOut: () => void;
};

const AuthenticationSessionContext = createContext<AuthenticationSessionContextValue | null>(null);

type AuthenticationSessionProviderProperties = { authenticationService: AuthenticationService; children: ReactNode };

export function AuthenticationSessionProvider({ authenticationService, children }: AuthenticationSessionProviderProperties) {
  const [session, setSession] = useState<AuthenticatedSession | null>(null);
  const signIn = useCallback(
    async (request: MobileTokenRequest) => {
      const authenticatedSession = await authenticationService.signIn(request);
      setSession(authenticatedSession);
      return authenticatedSession;
    },
    [authenticationService],
  );
  const register = useCallback((request: RegistrationRequest) => authenticationService.register(request), [authenticationService]);
  const signOut = useCallback(() => setSession(null), []);
  const value = useMemo(() => ({ session, signIn, register, signOut }), [session, signIn, register, signOut]);
  return <AuthenticationSessionContext.Provider value={value}>{children}</AuthenticationSessionContext.Provider>;
}

export function useAuthenticationSession(): AuthenticationSessionContextValue {
  const value = useContext(AuthenticationSessionContext);
  if (!value) {
    throw new MissingProviderError('AuthenticationSessionProvider');
  }
  return value;
}
