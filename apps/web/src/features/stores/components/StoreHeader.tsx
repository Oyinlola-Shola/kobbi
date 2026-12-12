"use client";

import type { StoreProfile } from "@kobbi/api-contracts";
import Image from "next/image";
import { useState } from "react";
import { StoreWordmark } from "@/components/stores/StoreWordmark";
import { StarIcon } from "@/components/ui/Icons";
import { formatCompactCount } from "@/utils/formatCompactCount";
import type { StoreThemeTemplate } from "@kobbi/mock-catalog";
import layoutStyles from "./StoreHeaderLayouts.module.css";
import styles from "./StoreHeader.module.css";

type StoreHeaderProps = {
  store: StoreProfile;
  theme: StoreThemeTemplate;
};

function StoreRating({ store }: { store: StoreProfile }) {
  if (store.rating === null || store.reviewCount === null) {
    return <p className={styles.storeRating}>New on Kobbi</p>;
  }
  return (
    <p className={styles.storeRating}>
      {store.rating}
      <StarIcon size={12} />
      ({formatCompactCount(store.reviewCount).toUpperCase()})
    </p>
  );
}

function FollowButton({ className }: { className: string }) {
  const [isFollowing, setIsFollowing] = useState(false);
  return (
    <button type="button" className={`${className} ${isFollowing ? styles.following : ""}`} aria-pressed={isFollowing} onClick={() => setIsFollowing((wasFollowing) => !wasFollowing)}>
      {isFollowing ? "Following" : "Follow"}
    </button>
  );
}

function StoreHeading({ store, className }: { store: StoreProfile; className: string }) {
  return <h1 className={className}>{store.name}</h1>;
}

export function StoreHeader({ store, theme }: StoreHeaderProps) {
  const banner = <Image src={store.bannerImageUrl} alt="" fill priority sizes="100vw" className={styles.bannerImage} />;
  if (theme.bannerLayout === "split") {
    return (
      <header className={layoutStyles.splitHeader}>
        <div className={layoutStyles.splitText}>
          <p className={layoutStyles.eyebrow}>A store on Kobbi</p>
          <StoreHeading store={store} className={layoutStyles.splitName} />
          <p className={layoutStyles.tagline}>{store.tagline}</p>
          <div className={layoutStyles.inlineMeta}>
            <StoreRating store={store} />
            <FollowButton className={layoutStyles.outlineFollow} />
          </div>
        </div>
        <div className={layoutStyles.splitMedia}>{banner}</div>
      </header>
    );
  }
  if (theme.bannerLayout === "fullBleed") {
    return (
      <header className={layoutStyles.fullBleedHeader}>
        {banner}
        <span className={layoutStyles.fullBleedScrim} aria-hidden="true" />
        <div className={layoutStyles.fullBleedText}>
          <StoreHeading store={store} className={layoutStyles.fullBleedName} />
          <p className={layoutStyles.tagline}>{store.tagline}</p>
          <div className={layoutStyles.inlineMeta}>
            <StoreRating store={store} />
            <FollowButton className={layoutStyles.accentFollow} />
          </div>
        </div>
      </header>
    );
  }
  if (theme.bannerLayout === "plain") {
    return (
      <header className={layoutStyles.plainHeader}>
        <StoreHeading store={store} className={layoutStyles.plainName} />
        <p className={layoutStyles.tagline}>{store.tagline}</p>
        <div className={layoutStyles.inlineMeta}>
          <StoreRating store={store} />
          <FollowButton className={layoutStyles.textFollow} />
        </div>
      </header>
    );
  }
  if (theme.bannerLayout === "stacked") {
    return (
      <header className={layoutStyles.stackedHeader}>
        <div className={layoutStyles.stackedMedia}>{banner}</div>
        <StoreHeading store={store} className={layoutStyles.stickerName} />
        <p className={layoutStyles.tagline}>{store.tagline}</p>
        <div className={layoutStyles.inlineMeta}>
          <StoreRating store={store} />
          <FollowButton className={layoutStyles.accentFollow} />
        </div>
      </header>
    );
  }
  return (
    <header className={styles.storeHeader}>
      {banner}
      <span className={styles.bannerScrim} aria-hidden="true" />
      <div className={styles.identity}>
        <h1 className={styles.storeName}>
          <StoreWordmark name={store.name} wordmarkStyle={store.wordmarkStyle} size="banner" className={styles.bannerWordmark} />
        </h1>
        <StoreRating store={store} />
        <FollowButton className={styles.followButton} />
      </div>
    </header>
  );
}
