import type { AuthenticatedUser, AuthenticationDevices, LoginRequest, RegistrationRequest, RequestPasswordReset } from "@kobbi/api-contracts";
import { readKobbiApiOrigin } from "@/config/apiOriginConfiguration";
import { KobbiApiRequestError, requestKobbiApi } from "./apiClient";
import { catalogDataSource } from "@/config/apiConfiguration";
import { readMockAuthenticatedUser, signInMockAccount, signOutMockAccount } from "./mockAuthenticationApi";

const crossSiteRequestForgeryCookieName = "XSRF-TOKEN";
export const authenticationChangedEvent = "kobbi.authentication-changed";

function readCrossSiteRequestForgeryToken(): string {
  const tokenCookie = document.cookie.split("; ").find((cookie) => cookie.startsWith(`${crossSiteRequestForgeryCookieName}=`));
  return tokenCookie ? decodeURIComponent(tokenCookie.slice(crossSiteRequestForgeryCookieName.length + 1)) : "";
}

async function prepareCrossSiteRequestForgeryCookie(): Promise<void> {
  const response = await fetch(`${readKobbiApiOrigin()}/sanctum/csrf-cookie`, {
    credentials: "include",
    headers: { Accept: "application/json", "X-Requested-With": "XMLHttpRequest" },
  });
  if (!response.ok) {
    throw new KobbiApiRequestError(response.status, null);
  }
}

export async function sendStateChangingRequest<ResponseData>(
  pathRelativeToVersionedApi: string,
  requestBody?: object,
  method: "POST" | "DELETE" = "POST",
): Promise<ResponseData> {
  await prepareCrossSiteRequestForgeryCookie();
  const response = await requestKobbiApi<ResponseData>(pathRelativeToVersionedApi, {
    method,
    body: requestBody ? JSON.stringify(requestBody) : undefined,
    headers: { "X-XSRF-TOKEN": readCrossSiteRequestForgeryToken(), "X-Requested-With": "XMLHttpRequest" },
  });
  return response.data;
}

export async function signInWithPassword(loginRequest: LoginRequest): Promise<AuthenticatedUser> {
  const user = await (catalogDataSource === "mock" ? signInMockAccount(loginRequest) : sendStateChangingRequest<AuthenticatedUser>("/auth/login", loginRequest));
  window.dispatchEvent(new Event(authenticationChangedEvent));
  return user;
}

export function registerAccount(registrationRequest: RegistrationRequest): Promise<AuthenticatedUser> {
  return sendStateChangingRequest<AuthenticatedUser>("/auth/register", registrationRequest);
}

export function requestPasswordResetLink(passwordResetRequest: RequestPasswordReset): Promise<void> {
  return sendStateChangingRequest<void>("/auth/password/reset/request", passwordResetRequest);
}

export async function signOut(): Promise<void> {
  if (catalogDataSource === "mock") {
    signOutMockAccount();
  } else {
    await sendStateChangingRequest<void>("/auth/logout");
  }
  window.dispatchEvent(new Event(authenticationChangedEvent));
}

export async function listAuthenticationDevices(): Promise<AuthenticationDevices> {
  const response = await requestKobbiApi<AuthenticationDevices>("/auth/devices", { headers: { "X-Requested-With": "XMLHttpRequest" } });
  return response.data;
}

export function revokeAuthenticationDevice(deviceKind: "sessions" | "tokens", deviceIdentifier: string): Promise<void> {
  return sendStateChangingRequest<void>(`/auth/devices/${deviceKind}/${encodeURIComponent(deviceIdentifier)}`, undefined, "DELETE");
}

export async function readAuthenticatedUser(): Promise<AuthenticatedUser | null> {
  if (catalogDataSource === "mock") {
    return readMockAuthenticatedUser();
  }
  try {
    const response = await requestKobbiApi<AuthenticatedUser>("/users/me", { headers: { "X-Requested-With": "XMLHttpRequest" } });
    return response.data;
  } catch (requestError) {
    if (requestError instanceof KobbiApiRequestError && requestError.httpStatusCode === 401) {
      return null;
    }
    throw requestError;
  }
}
