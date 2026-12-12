"use client";

import Image from "next/image";
import Link from "next/link";
import { useState } from "react";
import { StoreWordmark } from "@/components/stores/StoreWordmark";
import { StarIcon } from "@/components/ui/Icons";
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
      <Link href={`/stores/${store.slug}`} className={styles.coverLink} aria-label={`Visit ${store.name}`}>
        <Image src={store.coverImageUrl} alt="" fill sizes="464px" className={styles.cover} />
        <StoreWordmark name={store.name} wordmarkStyle={store.wordmarkStyle} className={styles.wordmark} />
      </Link>
      <div className={styles.footer}>
        <Link href={`/stores/${store.slug}`} className={styles.text}>
          <span className={styles.name}>{store.name}</span>
          {store.rating !== null && store.reviewCount !== null ? (
            <span className={styles.rating}>
              <StarIcon size={12} />
              {store.rating} ({formatCompactCount(store.reviewCount).toUpperCase()})
            </span>
          ) : null}
        </Link>
        <button type="button" className={`${styles.followButton} ${isFollowing ? styles.following : ""}`} style={{ backgroundColor: isFollowing ? undefined : store.glassColor }} aria-pressed={isFollowing} onClick={() => setIsFollowing((wasFollowing) => !wasFollowing)}>
          {isFollowing ? "Following" : "Follow"}
        </button>
      </div>
    </div>
  );
}
