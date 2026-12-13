"use client";

import { useRouter } from "next/navigation";
import { useEffect, type ReactNode } from "react";
import { readAuthenticatedUserDashboardPath } from "../api/readAuthenticatedUserDashboardPath";
import { readRedirectPathAfterAuthentication } from "../api/readRedirectPathAfterAuthentication";
import { useAuthenticatedUser } from "../hooks/useAuthenticatedUser";
import { AuthenticationPageFrame } from "./AuthenticationPageFrame";
import styles from "./AuthenticationForm.module.css";

export function GuestOnlyAuthentication({ children }: { children: ReactNode }) {
  const router = useRouter();
  const { authenticatedUserState, retry } = useAuthenticatedUser();

  useEffect(() => {
    if (authenticatedUserState.status === "signedIn") {
      router.replace(readRedirectPathAfterAuthentication(readAuthenticatedUserDashboardPath(authenticatedUserState.user)));
    }
  }, [authenticatedUserState, router]);

  if (authenticatedUserState.status === "signedOut") {
    return children;
  }
  return (
    <AuthenticationPageFrame>
      {authenticatedUserState.status === "failed" ? (
        <p className={styles.formMessage} role="alert">
          {authenticatedUserState.message}{" "}
          <button type="button" className={styles.secondaryButton} onClick={() => void retry()}>Try again</button>
        </p>
      ) : (
        <p className={styles.subheading} role="status">
          {authenticatedUserState.status === "checking" ? "Checking your account…" : "Opening your dashboard…"}
        </p>
      )}
    </AuthenticationPageFrame>
  );
}
