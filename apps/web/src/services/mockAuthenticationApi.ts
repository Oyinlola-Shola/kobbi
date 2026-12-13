import type { AuthenticatedUser, LoginRequest } from "@kobbi/api-contracts";
import { authenticateMockAccount, mockLoginAccounts, type MockLoginAccount } from "@kobbi/mock-catalog";

const mockSessionKey = "kobbi.mock-account";

function userFromAccount(account: MockLoginAccount): AuthenticatedUser {
  return { id: account.id, name: account.name, email: account.email, emailVerifiedAt: "2026-12-13T00:00:00.000Z", createdAt: "2026-12-13T00:00:00.000Z" };
}

export async function signInMockAccount(request: LoginRequest): Promise<AuthenticatedUser> {
  const account = authenticateMockAccount(request.email, request.password);
  window.sessionStorage.setItem(mockSessionKey, account.email);
  return userFromAccount(account);
}

export function readMockSessionAccount(): MockLoginAccount | null {
  if (typeof window === "undefined") {
    return null;
  }
  const email = window.sessionStorage.getItem(mockSessionKey);
  const account = mockLoginAccounts.find(candidate => candidate.email === email);
  return account ? { ...account, managedStoreSlugs: [...account.managedStoreSlugs] } : null;
}

export function readMockAuthenticatedUser(): AuthenticatedUser | null {
  const account = readMockSessionAccount();
  return account ? userFromAccount(account) : null;
}

export function signOutMockAccount(): void {
  window.sessionStorage.removeItem(mockSessionKey);
}
