"use client";

import type { ProductSummary } from "@kobbi/api-contracts";
import Link from "next/link";
import { useEffect, useState } from "react";
import { catalogApi } from "@/services/catalogApi";
import { errorCatalog, type ErrorAction, type ErrorKind } from "./errorCatalog";
import { ErrorProductScenery } from "./ErrorProductScenery";
import styles from "./ErrorScreen.module.css";

type ErrorScreenProps = {
  kind: ErrorKind;
  referenceCode?: string;
  onRetry?: () => void;
};

const actionLabels: Record<ErrorAction, string> = {
  home: "Back to the homepage",
  retry: "Try again",
  signIn: "Sign in",
  back: "Go back",
  cart: "View your cart",
  help: "Visit the help center",
};

const actionHrefs: Partial<Record<ErrorAction, string>> = { home: "/", signIn: "/sign-in", cart: "/carts", help: "/help" };

function ErrorActionControl({ action, isPrimary, onRetry }: { action: ErrorAction; isPrimary: boolean; onRetry?: () => void }) {
  const className = isPrimary ? styles.primaryAction : styles.secondaryAction;
  const href = actionHrefs[action];
  if (href) {
    return <Link href={href} className={className}>{actionLabels[action]}</Link>;
  }
  const handleClick = action === "back" ? () => window.history.back() : () => (onRetry ? onRetry() : window.location.reload());
  return (
    <button type="button" className={className} onClick={handleClick}>
      {actionLabels[action]}
    </button>
  );
}

const sceneryProductCount = 9;

function useSceneryProducts(isWanted: boolean): ProductSummary[] {
  const [sceneryProducts, setSceneryProducts] = useState<ProductSummary[]>([]);
  useEffect(() => {
    if (!isWanted) {
      return;
    }
    let isCurrent = true;
    catalogApi.listDeals().then((products) => isCurrent && setSceneryProducts(products.slice(0, sceneryProductCount))).catch(() => undefined);
    return () => {
      isCurrent = false;
    };
  }, [isWanted]);
  return sceneryProducts;
}

export function ErrorScreen({ kind, referenceCode, onRetry }: ErrorScreenProps) {
  const description = errorCatalog[kind];
  const sceneryProducts = useSceneryProducts(description.showsProductScenery);
  const isWordCode = Number.isNaN(Number(description.displayCode));
  return (
    <main className={styles.screen}>
      <section className={styles.hero} aria-labelledby="error-headline">
        <span className={styles.dotField} aria-hidden="true" />
        <p className={`${styles.statusCode} ${isWordCode ? styles.wordStatusCode : ""}`} aria-hidden="true">
          {Array.from(description.displayCode).map((character, characterIndex) => (
            <span key={characterIndex} className={styles.statusCharacter} style={{ animationDelay: `${characterIndex * 90}ms` }}>{character}</span>
          ))}
        </p>
        <div className={styles.message}>
          <p className={styles.eyebrow}>
            <span className="visually-hidden">Error {description.displayCode}: </span>
            {description.eyebrow}
          </p>
          <h1 id="error-headline" className={styles.headline}>{description.headline}</h1>
          <p className={styles.body}>{description.body}</p>
          <div className={styles.actions}>
            <ErrorActionControl action={description.primaryAction} isPrimary onRetry={onRetry} />
            <ErrorActionControl action={description.secondaryAction} isPrimary={false} onRetry={onRetry} />
          </div>
          {referenceCode ? <p className={styles.reference}>Reference: {referenceCode}</p> : null}
        </div>
      </section>
      {description.showsProductScenery && sceneryProducts.length > 0 ? <ErrorProductScenery products={sceneryProducts} /> : null}
    </main>
  );
}
