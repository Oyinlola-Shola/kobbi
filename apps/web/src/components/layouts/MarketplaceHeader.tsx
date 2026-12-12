"use client";

import Link from "next/link";
import { usePathname } from "next/navigation";
import { useCallback, useState } from "react";
import { useMockCartItemCount } from "@/features/carts/api/useMockCart";
import type { MarketplaceCategory } from "@/features/discovery/types/discoveryTypes";
import { findMockStore, toStoreSummary } from "@/features/stores/api/getMockStores";
import { CartFilledIcon, HamburgerIcon, OrderFilledIcon, SearchIcon } from "../ui/Icons";
import { KobbiLogo } from "../ui/KobbiLogo";
import { ThemeToggle } from "../ui/ThemeToggle";
import { HeaderSearch } from "./HeaderSearch";
import { MobileNavigationDrawer, MobileSearchSheet } from "./MobileHeaderSheets";
import styles from "./MarketplaceHeader.module.css";

type MarketplaceHeaderProps = {
  categories: MarketplaceCategory[];
  searchHints: string[];
};

const primaryNavigationLinks = [
  { href: "/categories/home", label: "Explore", activePathPrefix: "/categories" },
  { href: "/deals", label: "Deals", activePathPrefix: "/deals" },
];

export function MarketplaceHeader({ categories, searchHints }: MarketplaceHeaderProps) {
  const currentPathname = usePathname();
  const cartItemCount = useMockCartItemCount();
  const [openSheet, setOpenSheet] = useState<"navigation" | "search" | null>(null);
  const closeSheet = useCallback(() => setOpenSheet(null), []);
  const storeSlug = currentPathname.startsWith("/stores/") ? currentPathname.split("/")[2] : undefined;
  const scopedStoreProfile = storeSlug ? findMockStore(storeSlug) : undefined;
  const scopedStore = scopedStoreProfile ? toStoreSummary(scopedStoreProfile) : null;
  const cartLabel = cartItemCount > 0 ? `View cart, ${cartItemCount} items` : "View cart";

  return (
    <>
      <header className={styles.header}>
        <div className={styles.desktopBar}>
          <div className={styles.brandGroup}>
            <Link href="/" className={styles.logoLink} aria-label="Kobbi home">
              <KobbiLogo className={styles.logo} />
            </Link>
            <nav aria-label="Main" className={styles.primaryNavigation}>
              {primaryNavigationLinks.map((navigationLink) => (
                <Link key={navigationLink.href} href={navigationLink.href} className={styles.primaryNavigationLink} aria-current={currentPathname.startsWith(navigationLink.activePathPrefix) ? "page" : undefined}>
                  {navigationLink.label}
                </Link>
              ))}
            </nav>
          </div>
          <div className={styles.searchSlot}>
            <HeaderSearch key={storeSlug ?? "marketplace"} searchHints={searchHints} scopedStore={scopedStore} />
          </div>
          <div className={styles.utilityGroup}>
            <ThemeToggle className={styles.roundButton} />
            <Link href="/orders" className={styles.roundButton} aria-label="Track your package">
              <OrderFilledIcon />
            </Link>
            <Link href="/carts" className={`${styles.roundButton} ${cartItemCount > 0 ? styles.filledCartButton : ""}`} aria-label={cartLabel}>
              <CartFilledIcon />
              {cartItemCount > 0 ? <span aria-hidden="true">{cartItemCount}</span> : null}
            </Link>
            <Link href="/sign-in" className={styles.signInButton}>
              Sign in
            </Link>
          </div>
        </div>
        <div className={styles.mobileBar}>
          <div className={styles.mobileLeading}>
            <button type="button" className={styles.mobileIconButton} aria-label="Open menu" aria-expanded={openSheet === "navigation"} onClick={() => setOpenSheet("navigation")}>
              <HamburgerIcon />
            </button>
            <button type="button" className={styles.mobileIconButton} aria-label="Search products and stores" aria-expanded={openSheet === "search"} onClick={() => setOpenSheet("search")}>
              <SearchIcon />
            </button>
          </div>
          <Link href="/" className={styles.mobileLogoLink} aria-label="Kobbi home">
            <KobbiLogo className={styles.mobileLogo} />
          </Link>
          <Link href="/sign-in" className={`${styles.signInButton} ${styles.mobileSignIn}`}>
            Sign in
          </Link>
        </div>
      </header>
      {openSheet === "navigation" ? <MobileNavigationDrawer categories={categories} links={primaryNavigationLinks} onClose={closeSheet} /> : null}
      {openSheet === "search" ? <MobileSearchSheet searchHints={searchHints} scopedStore={scopedStore} onClose={closeSheet} /> : null}
    </>
  );
}
