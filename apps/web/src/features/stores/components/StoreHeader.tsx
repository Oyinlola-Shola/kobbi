"use client";

import Image from "next/image";
import { useState } from "react";
import { StoreWordmark } from "@/components/stores/StoreWordmark";
import { StarIcon } from "@/components/ui/Icons";
import { formatCompactCount } from "@/utils/formatCompactCount";
import type { StoreProfile } from "@kobbi/api-contracts";
import glassStyles from "./StoreGlass.module.css";
import styles from "./StoreHeader.module.css";

type StoreHeaderProps = {
  store: StoreProfile;
};

export function StoreHeader({ store }: StoreHeaderProps) {
  const [isFollowing, setIsFollowing] = useState(false);
  return (
    <header className={styles.storeHeader}>
      <Image src={store.bannerImageUrl} alt="" fill priority sizes="100vw" className={styles.bannerImage} />
      <span className={styles.bannerScrim} aria-hidden="true" />
      <span className={styles.storeBadge} aria-hidden="true">
        <span className={styles.storeBadgeLogo} style={{ color: store.cardColor }}>{store.name.charAt(0)}</span>
      </span>
      <div className={styles.identity}>
        <h1 className={styles.storeName}>
          <StoreWordmark name={store.name} wordmarkStyle={store.wordmarkStyle} size="banner" className={styles.bannerWordmark} />
        </h1>
        {store.rating !== null && store.reviewCount !== null ? (
          <p className={styles.storeRating}>
            {store.rating}
            <StarIcon size={12} />
            ({formatCompactCount(store.reviewCount).toUpperCase()})
          </p>
        ) : null}
        <button type="button" className={`${glassStyles.glassButton} ${styles.followButton} ${isFollowing ? styles.following : ""}`} aria-pressed={isFollowing} onClick={() => setIsFollowing((wasFollowing) => !wasFollowing)}>
          {isFollowing ? "Following" : "Follow"}
        </button>
      </div>
    </header>
  );
}
