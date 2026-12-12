"use client";

import Image from "next/image";
import Link from "next/link";
import { MinusIcon, PlusIcon, StarIcon } from "@/components/ui/Icons";
import { formatCompactCount } from "@/utils/formatCompactCount";
import { formatMinorCurrencyAmount } from "@/utils/formatMinorCurrencyAmount";
import { setMockCartQuantity } from "../api/mockCartStore";
import { useStoreCarts } from "../api/useMockCart";
import { EmptyState } from "@/components/ui/EmptyState";
import styles from "./CartPage.module.css";
import { productPath } from "@/utils/productPath";

export function CartPage() {
  const { storeCarts, isLoading } = useStoreCarts();
  return (
    <main className={styles.page}>
      <h1 className={styles.title}>Your cart</h1>
      <p className={styles.signInPrompt}>
        <Link href="/sign-in" className={styles.signInLink}>Sign in</Link> to see delivery estimates and checkout
      </p>
      {storeCarts.length === 0 && !isLoading ? (
        <EmptyState illustration="cart" title="Your cart is empty" body="Items you add appear here, grouped by store, so each store checks out on its own." action={{ label: "Start shopping", href: "/" }} />
      ) : null}
      <div className={styles.storeCarts}>
        {storeCarts.map((storeCart) => (
          <section key={storeCart.store.slug} id={storeCart.store.slug} className={styles.storeCart} aria-label={`${storeCart.store.name} cart`}>
            <Link href={`/stores/${storeCart.store.slug}`} className={styles.storeHeader}>
              <span className={styles.storeLogo} style={{ color: storeCart.store.cardColor }} aria-hidden="true">{storeCart.store.name.charAt(0)}</span>
              <span className={styles.storeText}>
                <span className={styles.storeName}>{storeCart.store.name}</span>
                {storeCart.store.rating !== null && storeCart.store.reviewCount !== null ? (
                  <span className={styles.storeRating}>{storeCart.store.rating}<StarIcon size={11} />({formatCompactCount(storeCart.store.reviewCount).toUpperCase()})</span>
                ) : null}
              </span>
            </Link>
            <ul className={styles.lines}>
              {storeCart.lines.map((line) => (
                <li key={line.product.id} className={styles.line}>
                  <Link href={productPath(line.product)} className={styles.lineImage} aria-label={line.product.title}>
                    <Image src={line.product.imageUrl} alt="" fill sizes="96px" />
                  </Link>
                  <div className={styles.lineDetails}>
                    <Link href={productPath(line.product)} className={styles.lineTitle}>{line.product.title}</Link>
                    <p className={styles.linePrice}>{formatMinorCurrencyAmount(line.product.price)}</p>
                    <div className={styles.quantityStepper} role="group" aria-label={`Quantity for ${line.product.title}`}>
                      <button type="button" aria-label={line.quantity === 1 ? "Remove item from cart" : "Decrease item quantity"} onClick={() => setMockCartQuantity(line.product.id, line.quantity - 1)}>
                        <MinusIcon size={14} />
                      </button>
                      <output aria-live="polite">{line.quantity}</output>
                      <button type="button" aria-label="Increase item quantity" disabled={line.quantity >= 10} onClick={() => setMockCartQuantity(line.product.id, line.quantity + 1)}>
                        <PlusIcon size={14} />
                      </button>
                    </div>
                  </div>
                </li>
              ))}
            </ul>
            <div className={styles.summary}>
              <p className={styles.subtotal}>
                <span>Subtotal ({storeCart.itemCount} {storeCart.itemCount === 1 ? "item" : "items"})</span>
                <span>{formatMinorCurrencyAmount(storeCart.subtotal)}</span>
              </p>
              <Link href="/sign-in" className={styles.primaryButton}>Continue to checkout</Link>
              <p className={styles.escrowNote}>Your payment is held in escrow until you confirm delivery.</p>
            </div>
          </section>
        ))}
      </div>
    </main>
  );
}
