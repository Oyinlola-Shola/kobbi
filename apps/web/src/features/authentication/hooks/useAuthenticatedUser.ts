"use client";

import type { AuthenticatedUser } from "@kobbi/api-contracts";
import { useCallback, useEffect, useState } from "react";
import { readAuthenticatedUser } from "@/services/authenticationApi";

export type AuthenticatedUserState =
  | { status: "checking" }
  | { status: "signedOut" }
  | { status: "signedIn"; user: AuthenticatedUser };

export function useAuthenticatedUser() {
  const [authenticatedUserState, setAuthenticatedUserState] = useState<AuthenticatedUserState>({ status: "checking" });

  useEffect(() => {
    let isCurrent = true;
    readAuthenticatedUser()
      .then((user) => isCurrent && setAuthenticatedUserState(user ? { status: "signedIn", user } : { status: "signedOut" }))
      .catch(() => isCurrent && setAuthenticatedUserState({ status: "signedOut" }));
    return () => {
      isCurrent = false;
    };
  }, []);

  const markSignedOut = useCallback(() => setAuthenticatedUserState({ status: "signedOut" }), []);

  return { authenticatedUserState, markSignedOut };
}
