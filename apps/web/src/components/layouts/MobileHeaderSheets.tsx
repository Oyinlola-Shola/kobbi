"use client";

import Image from "next/image";
import Link from "next/link";
import { useEffect, type ReactNode } from "react";
import type { MarketplaceCategory, StoreSummary } from "@kobbi/api-contracts";
import { CloseIcon } from "../ui/Icons";
import { KobbiLogo } from "../ui/KobbiLogo";
import { ThemeToggle } from "../ui/ThemeToggle";
import { HeaderSearch } from "./HeaderSearch";
import { AccountNavigation } from "./AccountNavigation";
import styles from "./MobileHeaderSheets.module.css";

function useCloseOnEscape(onClose: () => void) {
  useEffect(() => {
    function handleKeyDown(event: KeyboardEvent) {
      if (event.key === "Escape") {
        onClose();
      }
    }
    window.addEventListener("keydown", handleKeyDown);
    document.body.style.overflow = "hidden";
    return () => {
      window.removeEventListener("keydown", handleKeyDown);
      document.body.style.overflow = "";
    };
  }, [onClose]);
}

function SheetFrame({ label, placement, onClose, children }: { label: string; placement: "left" | "top"; onClose: () => void; children: ReactNode }) {
  useCloseOnEscape(onClose);
  return (
    <div className={styles.overlay} onClick={onClose}>
      <div role="dialog" aria-modal="true" aria-label={label} className={`${styles.sheet} ${styles[placement]}`} onClick={(event) => event.stopPropagation()}>
        {children}
      </div>
    </div>
  );
}

type MobileNavigationDrawerProps = {
  categories: MarketplaceCategory[];
  links: { href: string; label: string }[];
  onClose: () => void;
};

export function MobileNavigationDrawer({ categories, links, onClose }: MobileNavigationDrawerProps) {
  return (
    <SheetFrame label="Menu" placement="left" onClose={onClose}>
      <div className={styles.drawerHeader}>
        <KobbiLogo className={styles.drawerLogo} />
        <button type="button" className={styles.closeButton} aria-label="Close menu" onClick={onClose}>
          <CloseIcon />
        </button>
      </div>
      <nav aria-label="Menu" className={styles.drawerNavigation}>
        <AccountNavigation className={styles.drawerPrimaryLink} inline onClose={onClose} />
        {links.map((link) => (
          <Link key={link.href} href={link.href} className={styles.drawerPrimaryLink} onClick={onClose}>
            {link.label}
          </Link>
        ))}
        <p className={styles.drawerHeading}>Categories</p>
        {categories.map((category) => (
          <Link key={category.slug} href={category.href} className={styles.drawerCategoryLink} onClick={onClose}>
            <span className={styles.drawerCategoryImage}>
              {category.thumbnailUrl ? <Image src={category.thumbnailUrl} alt="" fill sizes="32px" /> : null}
            </span>
            {category.name}
          </Link>
        ))}
      </nav>
      <div className={styles.drawerFooter}>
        <span>Appearance</span>
        <ThemeToggle className={styles.closeButton} />
      </div>
    </SheetFrame>
  );
}

type MobileSearchSheetProps = {
  searchHints: string[];
  scopedStore: StoreSummary | null;
  onClose: () => void;
};

export function MobileSearchSheet({ searchHints, scopedStore, onClose }: MobileSearchSheetProps) {
  return (
    <SheetFrame label="Search" placement="top" onClose={onClose}>
      <div className={styles.searchHeader}>
        <div className={styles.searchSlot}>
          <HeaderSearch searchHints={searchHints} scopedStore={scopedStore} autoFocus onNavigate={onClose} />
        </div>
        <button type="button" className={styles.closeButton} aria-label="Close search" onClick={onClose}>
          <CloseIcon />
        </button>
      </div>
    </SheetFrame>
  );
}
