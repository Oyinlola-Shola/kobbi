"use client";

import Link from "next/link";
import { useRouter } from "next/navigation";
import { useState } from "react";
import { useAuthenticatedUser } from "@/features/authentication/hooks/useAuthenticatedUser";
import { createCommunicationApi } from "@/features/dashboard/api/communicationApi";
import styles from "./StorePage.module.css";

export function StoreMessageButton({ storeSlug, storeName }: { storeSlug: string; storeName: string }) {
  const { authenticatedUserState, retry } = useAuthenticatedUser();
  const router = useRouter();
  const [isStarting, setIsStarting] = useState(false);
  const [error, setError] = useState("");

  async function startConversation() {
    setIsStarting(true);
    setError("");
    try {
      const conversation = await createCommunicationApi().startStoreConversation({ storeSlug });
      router.push(`/account/dashboard?view=messages&conversation=${encodeURIComponent(conversation.id)}`);
    } catch (failure) {
      setError(failure instanceof Error ? failure.message : "The conversation could not start. Please try again.");
    } finally {
      setIsStarting(false);
    }
  }

  return (
    <div className={styles.storeActions}>
      {authenticatedUserState.status === "signedOut" ? (
        <Link className={styles.messageButton} href={`/sign-in?next=${encodeURIComponent(`/stores/${storeSlug}`)}`}>Sign in to message {storeName}</Link>
      ) : authenticatedUserState.status === "failed" ? (
        <button type="button" className={styles.messageButton} onClick={() => void retry()}>Retry account to message store</button>
      ) : (
        <button type="button" className={styles.messageButton} disabled={isStarting || authenticatedUserState.status !== "signedIn"} onClick={() => void startConversation()}>
          {isStarting ? "Opening conversation…" : "Message store"}
        </button>
      )}
      {error ? <p role="alert">{error}</p> : null}
    </div>
  );
}
