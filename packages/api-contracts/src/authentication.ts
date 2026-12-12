export type RegistrationRequest = {
  name: string;
  email: string;
  password: string;
  password_confirmation: string;
  turnstileToken: string;
};

export type LoginRequest = {
  email: string;
  password: string;
  turnstileToken: string;
  code?: string;
};

export type MobileTokenRequest = LoginRequest & {
  deviceName: string;
};

export type MobileToken = {
  token: string;
};

export type RequestPasswordReset = {
  email: string;
};

export type ResetPasswordRequest = RequestPasswordReset & {
  token: string;
  password: string;
  password_confirmation: string;
};

export type VerifyEmailRequest = {
  token: string;
};

export type ChangePasswordRequest = {
  currentPassword: string;
  password: string;
  password_confirmation: string;
};

export type AuthenticatorSetup = {
  secret: string;
  uri: string;
};

export type AuthenticatorSetupRequest = {
  password: string;
};

export type AuthenticatorCodeRequest = {
  code: string;
};

export type DisableAuthenticatorRequest = AuthenticatorCodeRequest & {
  password: string;
};

export type AuthenticationDevices = {
  sessions: BrowserAuthenticationSession[];
  tokens: MobileAuthenticationToken[];
};

export type BrowserAuthenticationSession = {
  id: string;
  userAgent: string | null;
  ipAddress: string | null;
  lastActiveAt: string;
  createdAt: string;
  current: boolean;
};

export type MobileAuthenticationToken = {
  id: string;
  name: string;
  lastUsedAt: string | null;
  createdAt: string | null;
  expiresAt: string | null;
  current: boolean;
};
