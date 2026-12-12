"use client";

import Link from "next/link";
import { useState } from "react";
import { StoreWordmark } from "@/components/stores/StoreWordmark";
import type { StoreSummary } from "@/features/stores/types/storeTypes";
import { formatCompactCount } from "@/utils/formatCompactCount";
import styles from "./ProductStoreCard.module.css";

type ProductStoreCardProps = {
  store: StoreSummary;
};

export function ProductStoreCard({ store }: ProductStoreCardProps) {
  const [isFollowing, setIsFollowing] = useState(false);
  return (
    <div className={styles.storeCard} style={{ backgroundColor: store.pageColor }}>
      <Link href={`/stores/${store.slug}`} className={styles.storeLink}>
        <span className={styles.logo} style={{ backgroundColor: store.cardColor }} aria-hidden="true">
          <StoreWordmark name={store.name.charAt(0)} wordmarkStyle={store.wordmarkStyle} size="small" />
        </span>
        <span className={styles.text}>
          <span className={styles.name}>{store.name}</span>
          {store.rating !== null && store.reviewCount !== null ? <span className={styles.rating}>{store.rating} ★ ({formatCompactCount(store.reviewCount).toUpperCase()})</span> : null}
        </span>
      </Link>
      <button type="button" className={`${styles.followButton} ${isFollowing ? styles.following : ""}`} aria-pressed={isFollowing} onClick={() => setIsFollowing((wasFollowing) => !wasFollowing)}>
        {isFollowing ? "Following" : "Follow"}
      </button>
    </div>
  );
}
