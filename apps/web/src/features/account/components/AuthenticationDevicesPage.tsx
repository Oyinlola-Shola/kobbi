"use client";

import Link from "next/link";
import { SignInPrompt } from "@/features/authentication/components/SignInPrompt";
import { useAuthenticatedUser } from "@/features/authentication/hooks/useAuthenticatedUser";
import { AuthenticationDeviceList } from "./AuthenticationDeviceList";
import styles from "./AccountPages.module.css";

export function AuthenticationDevicesPage() {
  const { authenticatedUserState, retry } = useAuthenticatedUser();
  return (
    <div className={styles.page}>
      <header>
        <Link href="/account" className={styles.breadcrumb}>Account</Link>
        <h1 className={styles.title}>Signed-in devices</h1>
        <p className={styles.lead}>Browsers and apps that are signed in to your Kobbi account. Sign out of any you don’t recognise.</p>
      </header>
      {authenticatedUserState.status === "checking" ? <div className={styles.loadingCard} role="status" aria-label="Checking your account" /> : null}
      {authenticatedUserState.status === "failed" ? <p role="alert">{authenticatedUserState.message} <button type="button" onClick={() => void retry()}>Try again</button></p> : null}
      {authenticatedUserState.status === "signedOut" ? (
        <SignInPrompt title="Sign in to manage your devices" body="You need to be signed in to see where your account is in use." returnPath="/account/devices" />
      ) : null}
      {authenticatedUserState.status === "signedIn" ? <AuthenticationDeviceList /> : null}
    </div>
  );
}
