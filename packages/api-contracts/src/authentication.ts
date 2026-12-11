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
};

export type MobileTokenRequest = LoginRequest & {
  deviceName: string;
};

export type MobileToken = {
  token: string;
};
