"use client";

import { useInViewOnce } from "@/hooks/useInViewOnce";
import { KobbiLogo } from "../ui/KobbiLogo";
import styles from "./MarketplaceFooter.module.css";

export function FooterWordmark() {
  const { elementReference, hasEnteredView } = useInViewOnce<HTMLDivElement>(0.2);
  return (
    <div ref={elementReference} className={`${styles.wordmarkFrame} ${hasEnteredView ? styles.wordmarkVisible : ""}`}>
      <KobbiLogo className={styles.wordmark} title="Kobbi" />
    </div>
  );
}
