"use client";

import Link from "next/link";
import { useState } from "react";
import { mockLoginAccounts } from "@kobbi/mock-catalog";
import { catalogDataSource } from "@/config/apiConfiguration";
import { useAuthenticatedUser } from "@/features/authentication/hooks/useAuthenticatedUser";
import { signOut } from "@/services/authenticationApi";
import styles from "./AccountNavigation.module.css";

export function AccountNavigation({ className }: { className: string }) {
  const { authenticatedUserState, retry } = useAuthenticatedUser();
  const [isSigningOut, setIsSigningOut] = useState(false);
  const [error, setError] = useState("");

  async function handleSignOut() {
    setIsSigningOut(true);
    setError("");
    try {
      await signOut();
    } catch (failure) {
      setError(failure instanceof Error ? failure.message : "We could not sign you out. Please try again.");
    } finally {
      setIsSigningOut(false);
    }
  }

  if (authenticatedUserState.status === "checking") {
    return <span className={className} role="status" aria-label="Checking your account">Account…</span>;
  }
  if (authenticatedUserState.status === "failed") {
    return <button type="button" className={className} title={authenticatedUserState.message} onClick={() => void retry()}>Retry account</button>;
  }
  if (authenticatedUserState.status === "signedOut") {
    return <Link href="/sign-in" className={className}>Sign in</Link>;
  }
  const { user } = authenticatedUserState;
  const dashboardPath = catalogDataSource === "mock" ? mockLoginAccounts.find(account => account.id === user.id)?.dashboardPath ?? "/account/dashboard" : "/account/dashboard";
  return (
    <details className={styles.menu} key={user.id}>
      <summary className={`${className} ${styles.trigger}`} aria-label={`Account menu for ${user.name}`}>Account</summary>
      <nav className={styles.links} aria-label="Your account">
        <strong>{user.name}</strong>
        <Link href={dashboardPath}>My dashboard</Link>
        <Link href="/account/dashboard?view=messages">Messages</Link>
        <Link href="/account">Account settings</Link>
        <button type="button" disabled={isSigningOut} onClick={() => void handleSignOut()}>{isSigningOut ? "Signing out…" : "Sign out"}</button>
        {error ? <p role="alert">{error}</p> : null}
      </nav>
    </details>
  );
}
