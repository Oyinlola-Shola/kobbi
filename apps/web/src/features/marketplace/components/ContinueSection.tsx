"use client";

import Image from "next/image";
import Link from "next/link";
import { HorizontalRail } from "@/components/ui/HorizontalRail";
import { PricePill } from "@/components/ui/PricePill";
import { buildMockStoreCarts } from "@/features/carts/api/buildMockStoreCarts";
import { useMockCart } from "@/features/carts/api/useMockCart";
import { formatMinorCurrencyAmount } from "@/utils/formatMinorCurrencyAmount";
import { SectionHeading } from "./SectionHeading";
import homeStyles from "./MarketplaceHome.module.css";
import styles from "./ContinueSection.module.css";

export function ContinueSection() {
  const storeCarts = buildMockStoreCarts(useMockCart());
  if (storeCarts.length === 0) {
    return null;
  }
  return (
    <section className={homeStyles.section} aria-labelledby="continue-heading">
      <div className={homeStyles.headingRow}>
        <SectionHeading headingIdentifier="continue-heading" title="Continue" />
      </div>
      <HorizontalRail>
        {storeCarts.flatMap((storeCart) => [
          <div key={storeCart.store.slug} className={styles.storeCartCard}>
            <div className={styles.storeCartHeader}>
              <div>
                <span className={styles.storeMark} style={{ backgroundColor: storeCart.store.cardColor }} aria-hidden="true">{storeCart.store.name.charAt(0)}</span>
                <p className={styles.storeName}>{storeCart.store.name}</p>
                <p className={styles.subtotal}>Subtotal: <strong>{formatMinorCurrencyAmount(storeCart.subtotal)}</strong></p>
              </div>
              <div className={styles.thumbnailStack} aria-hidden="true">
                {storeCart.lines.slice(0, 3).map((line, lineIndex) => (
                  <span key={line.product.id} className={styles.stackedThumbnail} style={{ zIndex: 3 - lineIndex, transform: `translateX(${lineIndex * -14}px) rotate(${lineIndex * -6}deg)` }}>
                    <Image src={line.product.imageUrl} alt="" fill sizes="56px" className={styles.thumbnailImage} />
                  </span>
                ))}
                <span className={styles.countBadge}>{storeCart.itemCount}</span>
              </div>
            </div>
            <Link href={`/carts#${storeCart.store.slug}`} className={styles.checkoutButton}>
              Continue to checkout
            </Link>
          </div>,
          ...storeCart.lines.map((line) => (
            <Link key={`${storeCart.store.slug}-${line.product.id}`} href={`/products/${line.product.slug}`} className={styles.cartProductTile} aria-label={`View ${line.product.title} details`}>
              <Image src={line.product.imageUrl} alt="" fill sizes="190px" className={styles.thumbnailImage} />
              <PricePill product={line.product} />
            </Link>
          )),
        ])}
      </HorizontalRail>
    </section>
  );
}
