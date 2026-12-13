import type { AuthenticatedUser } from "@kobbi/api-contracts";
import { authenticationChangedEvent, readAuthenticatedUser } from "./authenticationApi";

export type AuthenticatedUserState =
  | { status: "checking" }
  | { status: "signedOut" }
  | { status: "signedIn"; user: AuthenticatedUser }
  | { status: "failed"; message: string };

const serverSnapshot: AuthenticatedUserState = { status: "checking" };
const listeners = new Set<() => void>();
let snapshot: AuthenticatedUserState = serverSnapshot;
let requestSequence = 0;

function publish(state: AuthenticatedUserState) {
  snapshot = state;
  listeners.forEach(listener => listener());
}

export async function refreshAuthenticatedUser(): Promise<void> {
  const sequence = ++requestSequence;
  publish({ status: "checking" });
  try {
    const user = await readAuthenticatedUser();
    if (sequence === requestSequence) {
      publish(user ? { status: "signedIn", user } : { status: "signedOut" });
    }
  } catch (error) {
    if (sequence === requestSequence) {
      publish({ status: "failed", message: error instanceof Error ? error.message : "Your account could not load. Please try again." });
    }
  }
}

function onAuthenticationChanged() {
  void refreshAuthenticatedUser();
}

export function subscribeAuthenticatedUser(listener: () => void) {
  listeners.add(listener);
  if (listeners.size === 1) {
    window.addEventListener(authenticationChangedEvent, onAuthenticationChanged);
    void refreshAuthenticatedUser();
  }
  return () => {
    listeners.delete(listener);
    if (listeners.size === 0) {
      window.removeEventListener(authenticationChangedEvent, onAuthenticationChanged);
      requestSequence++;
      snapshot = serverSnapshot;
    }
  };
}

export function markAuthenticatedUserSignedOut() {
  requestSequence++;
  publish({ status: "signedOut" });
}

export const getAuthenticatedUserSnapshot = (): AuthenticatedUserState => snapshot;
export const getServerAuthenticatedUserSnapshot = (): AuthenticatedUserState => serverSnapshot;
