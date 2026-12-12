"use client";

import Link from "next/link";
import { useState } from "react";
import { MoreIcon } from "@/components/ui/Icons";
import styles from "./ProductPurchasePanel.module.css";

type ProductStoreMenuProps = {
  storeSlug: string;
  storeName: string;
};

export function ProductStoreMenu({ storeSlug, storeName }: ProductStoreMenuProps) {
  const [isOpen, setIsOpen] = useState(false);
  const [copyStatus, setCopyStatus] = useState("");

  async function copyLink() {
    try {
      await navigator.clipboard.writeText(window.location.href);
      setCopyStatus("Link copied");
    } catch {
      setCopyStatus("Couldn't copy the link");
    }
  }

  return (
    <div
      className={styles.storeMenu}
      onBlur={(event) => {
        if (!event.currentTarget.contains(event.relatedTarget as Node | null)) {
          setIsOpen(false);
          setCopyStatus("");
        }
      }}
    >
      <button type="button" className={styles.moreButton} aria-label="More actions" aria-expanded={isOpen} onClick={() => setIsOpen((wasOpen) => !wasOpen)}>
        <MoreIcon size={18} />
      </button>
      {isOpen ? (
        <div className={styles.storeMenuPanel} role="menu">
          <Link href={`/stores/${storeSlug}`} role="menuitem" className={styles.storeMenuItem}>
            Visit {storeName}
          </Link>
          <button type="button" role="menuitem" className={styles.storeMenuItem} onClick={copyLink}>
            {copyStatus || "Copy link"}
          </button>
        </div>
      ) : null}
    </div>
  );
}
