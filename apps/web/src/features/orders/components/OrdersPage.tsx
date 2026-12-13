"use client";

import Link from "next/link";
import { EmptyState } from "@/components/ui/EmptyState";
import { SignInPrompt } from "@/features/authentication/components/SignInPrompt";
import { useAuthenticatedUser } from "@/features/authentication/hooks/useAuthenticatedUser";
import { EscrowTimeline } from "./EscrowTimeline";
import styles from "./OrdersPage.module.css";

function OrdersContent() {
  const { authenticatedUserState, retry } = useAuthenticatedUser();
  if (authenticatedUserState.status === "checking") {
    return <div className={styles.loadingCard} role="status" aria-label="Checking your account" />;
  }
  if (authenticatedUserState.status === "failed") {
    return <p role="alert">{authenticatedUserState.message} <button type="button" onClick={() => void retry()}>Try again</button></p>;
  }
  if (authenticatedUserState.status === "signedOut") {
    return (
      <SignInPrompt
        title="Sign in to see your orders"
        body="Track deliveries, confirm receipt, and see when your payment is released to each store."
        returnPath="/orders"
      />
    );
  }
  return (
    <div className={styles.emptyCard}>
      <EmptyState
        illustration="orders"
        title="No orders yet"
        body="When you buy from a store on Kobbi, your order and its delivery status will show up here."
        action={{ label: "Start exploring", href: "/categories/home" }}
      />
    </div>
  );
}

export function OrdersPage() {
  return (
    <div className={styles.page}>
      <header className={styles.header}>
        <h1 className={styles.title}>Orders</h1>
        <p className={styles.lead}>Each order is from one store, and your payment stays in escrow until you confirm delivery.</p>
      </header>
      <OrdersContent />
      <section className={styles.escrowSection} aria-labelledby="orders-escrow-title">
        <div className={styles.escrowHeader}>
          <h2 id="orders-escrow-title" className={styles.sectionTitle}>How your order is protected</h2>
          <Link href="/about/escrow" className={styles.sectionLink}>Learn about escrow</Link>
        </div>
        <EscrowTimeline label="Order protection stages" />
      </section>
    </div>
  );
}
