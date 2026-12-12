import Link from "next/link";
import type { ReactNode } from "react";
import { CartFilledIcon, HeartIcon, OrderFilledIcon, SearchIcon, SlidersIcon, StarIcon } from "./Icons";
import styles from "./EmptyState.module.css";

export type EmptyStateIllustration = "search" | "cart" | "store" | "reviews" | "orders" | "saved" | "filters";

type EmptyStateProps = {
  illustration: EmptyStateIllustration;
  title: string;
  body: string;
  action?: { label: string; href: string } | { label: string; onClick: () => void };
  size?: "regular" | "compact";
};

const illustrationIcons: Record<EmptyStateIllustration, ReactNode> = {
  search: <SearchIcon size={26} />,
  cart: <CartFilledIcon size={26} />,
  store: <OrderFilledIcon size={26} />,
  reviews: <StarIcon size={26} />,
  orders: <OrderFilledIcon size={26} />,
  saved: <HeartIcon size={26} />,
  filters: <SlidersIcon size={26} />,
};

export function EmptyState({ illustration, title, body, action, size = "regular" }: EmptyStateProps) {
  return (
    <div className={`${styles.emptyState} ${styles[size]}`} role="status">
      <span className={styles.illustration} aria-hidden="true">
        <span className={`${styles.card} ${styles.backCard}`} />
        <span className={`${styles.card} ${styles.middleCard}`} />
        <span className={`${styles.card} ${styles.frontCard}`}>{illustrationIcons[illustration]}</span>
        <span className={`${styles.sparkle} ${styles.sparkleOne}`} />
        <span className={`${styles.sparkle} ${styles.sparkleTwo}`} />
      </span>
      <p className={styles.title}>{title}</p>
      <p className={styles.body}>{body}</p>
      {action ? (
        "href" in action ? (
          <Link href={action.href} className={styles.action}>{action.label}</Link>
        ) : (
          <button type="button" className={styles.action} onClick={action.onClick}>{action.label}</button>
        )
      ) : null}
    </div>
  );
}
