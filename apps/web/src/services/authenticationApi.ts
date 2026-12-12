import type { AuthenticatedUser, AuthenticationDevices, LoginRequest, RegistrationRequest, RequestPasswordReset } from "@kobbi/api-contracts";
import { readKobbiApiOrigin } from "@/config/apiOriginConfiguration";
import { KobbiApiRequestError, requestKobbiApi } from "./apiClient";

const crossSiteRequestForgeryCookieName = "XSRF-TOKEN";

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

async function sendStateChangingRequest<ResponseData>(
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

async function ignoreEmptySuccessBody(pendingRequest: Promise<unknown>): Promise<void> {
  try {
    await pendingRequest;
  } catch (requestError) {
    if (!(requestError instanceof SyntaxError)) {
      throw requestError;
    }
  }
}

export function signInWithPassword(loginRequest: LoginRequest): Promise<AuthenticatedUser> {
  return sendStateChangingRequest<AuthenticatedUser>("/auth/login", loginRequest);
}

export function registerAccount(registrationRequest: RegistrationRequest): Promise<AuthenticatedUser> {
  return sendStateChangingRequest<AuthenticatedUser>("/auth/register", registrationRequest);
}

export function requestPasswordResetLink(passwordResetRequest: RequestPasswordReset): Promise<void> {
  return ignoreEmptySuccessBody(sendStateChangingRequest<null>("/auth/password/reset/request", passwordResetRequest));
}

export function signOut(): Promise<void> {
  return ignoreEmptySuccessBody(sendStateChangingRequest<null>("/auth/logout"));
}

export async function listAuthenticationDevices(): Promise<AuthenticationDevices> {
  const response = await requestKobbiApi<AuthenticationDevices>("/auth/devices", { headers: { "X-Requested-With": "XMLHttpRequest" } });
  return response.data;
}

export function revokeAuthenticationDevice(deviceKind: "sessions" | "tokens", deviceIdentifier: string): Promise<void> {
  return ignoreEmptySuccessBody(
    sendStateChangingRequest<null>(`/auth/devices/${deviceKind}/${encodeURIComponent(deviceIdentifier)}`, undefined, "DELETE"),
  );
}

export async function readAuthenticatedUser(): Promise<AuthenticatedUser | null> {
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
