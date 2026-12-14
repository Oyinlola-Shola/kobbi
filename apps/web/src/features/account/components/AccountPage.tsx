"use client";

import type { AuthenticatedUser } from "@kobbi/api-contracts";
import Link from "next/link";
import { useState } from "react";
import { ArrowRightIcon } from "@/components/ui/Icons";
import { SignInPrompt } from "@/features/authentication/components/SignInPrompt";
import { useAuthenticatedUser } from "@/features/authentication/hooks/useAuthenticatedUser";
import { signOut } from "@/services/authenticationApi";
import { type AccountSection, accountSections } from "../api/accountSections";
import { BuyerSettings } from "./BuyerSettings";
import styles from "./AccountPages.module.css";

function ProfileDetails({ user }: { user: AuthenticatedUser }) {
  return (
    <dl className={styles.profileDetails}>
      <div>
        <dt>Name</dt>
        <dd>{user.name}</dd>
      </div>
      <div>
        <dt>Email</dt>
        <dd>{user.email}</dd>
      </div>
      <div>
        <dt>Email status</dt>
        <dd>{user.emailVerifiedAt ? "Verified" : "Not verified yet"}</dd>
      </div>
    </dl>
  );
}

function AccountSectionCard({ section, user }: { section: AccountSection; user: AuthenticatedUser | null }) {
  return (
    <section className={styles.sectionCard} aria-labelledby={`account-${section.identifier}`}>
      <h2 id={`account-${section.identifier}`} className={styles.sectionTitle}>{section.title}</h2>
      {section.identifier === "profile" && user ? <ProfileDetails user={user} /> : <p className={styles.sectionDescription}>{section.description}</p>}
      {section.links.length > 0 ? (
        <ul className={styles.sectionLinks}>
          {section.links.map((sectionLink) => (
            <li key={sectionLink.href}>
              <Link href={sectionLink.href} className={styles.sectionLink}>
                {sectionLink.label}
                <ArrowRightIcon size={16} />
              </Link>
            </li>
          ))}
        </ul>
      ) : null}
    </section>
  );
}

export function AccountPage() {
  const { authenticatedUserState, markSignedOut, retry } = useAuthenticatedUser();
  const [signOutMessage, setSignOutMessage] = useState<string | null>(null);
  const user = authenticatedUserState.status === "signedIn" ? authenticatedUserState.user : null;

  async function signOutOfKobbi() {
    setSignOutMessage(null);
    try {
      await signOut();
      markSignedOut();
    } catch {
      setSignOutMessage("We couldn’t sign you out. Please try again.");
    }
  }

  return (
    <div className={styles.page}>
      <header className={styles.header}>
        <div>
          <h1 className={styles.title}>{user ? `Hi, ${user.name}` : "Your account"}</h1>
          <p className={styles.lead}>Manage your profile, security, saved items, and orders.</p>
        </div>
        {user ? (
          <button type="button" className={styles.secondaryButton} onClick={() => void signOutOfKobbi()}>Sign out</button>
        ) : null}
      </header>
      {signOutMessage ? <p className={styles.errorMessage} role="alert">{signOutMessage}</p> : null}
      {authenticatedUserState.status === "checking" ? <div className={styles.loadingCard} role="status" aria-label="Checking your account" /> : null}
      {authenticatedUserState.status === "failed" ? <p role="alert">{authenticatedUserState.message} <button type="button" onClick={() => void retry()}>Try again</button></p> : null}
      {authenticatedUserState.status === "signedOut" ? (
        <SignInPrompt title="Sign in to your account" body="Sign in or create an account to manage your details, see your orders, and keep your account secure." returnPath="/account" />
      ) : null}
      <div className={styles.sectionGrid}>
        <BuyerSettings />
        {accountSections.map((section) => (
          <AccountSectionCard key={section.identifier} section={section} user={user} />
        ))}
      </div>
    </div>
  );
}
