"use client";

import Link from "next/link";
import { usePathname } from "next/navigation";
import type { MarketplaceCategory } from "@/features/marketplace/types/marketplaceHomeTypes";
import { CartIcon, PackageIcon } from "../ui/Icons";
import { KobbiLogo } from "../ui/KobbiLogo";
import { ThemeToggle } from "../ui/ThemeToggle";
import { CategoryRail } from "./CategoryRail";
import { RotatingSearchField } from "./RotatingSearchField";
import styles from "./MarketplaceHeader.module.css";

type MarketplaceHeaderProps = {
  categories: MarketplaceCategory[];
  searchHints: string[];
  cartItemCount: number;
};

const primaryNavigationLinks = [
  { href: "/categories", label: "Explore" },
  { href: "/deals", label: "Deals" },
];

export function MarketplaceHeader({ categories, searchHints, cartItemCount }: MarketplaceHeaderProps) {
  const currentPathname = usePathname();
  const cartLabel = cartItemCount > 0 ? `View cart, ${cartItemCount} items` : "View cart";

  return (
    <header className={styles.header}>
      <div className={styles.topBar}>
        <div className={styles.brandGroup}>
          <Link href="/" className={styles.logo} aria-label="Kobbi home">
            <KobbiLogo className={styles.logoMark} />
          </Link>
          <nav aria-label="Main" className={styles.primaryNavigation}>
            {primaryNavigationLinks.map((navigationLink) => (
              <Link
                key={navigationLink.href}
                href={navigationLink.href}
                className={styles.primaryNavigationLink}
                aria-current={currentPathname.startsWith(navigationLink.href) ? "page" : undefined}
              >
                {navigationLink.label}
              </Link>
            ))}
          </nav>
        </div>
        <div className={styles.searchSlot}>
          <RotatingSearchField searchHints={searchHints} />
        </div>
        <div className={styles.utilityGroup}>
          <ThemeToggle className={`${styles.iconButton} ${styles.themeToggle}`} />
          <Link href="/orders" className={styles.iconButton} aria-label="Track your package">
            <PackageIcon />
          </Link>
          <Link href="/carts" className={`${styles.iconButton} ${cartItemCount > 0 ? styles.filledCartButton : ""}`} aria-label={cartLabel}>
            <CartIcon />
            {cartItemCount > 0 ? <span aria-hidden="true">{cartItemCount}</span> : null}
          </Link>
          <Link href="/sign-in" className={styles.signInButton}>
            Sign in
          </Link>
        </div>
      </div>
      <CategoryRail categories={categories} />
    </header>
  );
}
