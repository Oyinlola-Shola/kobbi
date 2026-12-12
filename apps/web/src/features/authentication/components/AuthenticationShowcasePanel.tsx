"use client";

import Image from "next/image";
import { useState } from "react";
import { PauseIcon, PlayIcon } from "@/components/ui/Icons";
import { usePrefersReducedMotion } from "@/hooks/usePrefersReducedMotion";
import { authenticationShowcaseColumns } from "../api/authenticationShowcaseImages";
import styles from "./AuthenticationShowcasePanel.module.css";

export function AuthenticationShowcasePanel() {
  const prefersReducedMotion = usePrefersReducedMotion();
  const [pausedByVisitor, setPausedByVisitor] = useState<boolean | null>(null);
  const isPaused = pausedByVisitor ?? prefersReducedMotion;

  return (
    <aside className={styles.panel} data-paused={isPaused} aria-label="Kobbi marketplace showcase">
      <div className={styles.collage} aria-hidden="true">
        {authenticationShowcaseColumns.map((columnImageUrls, columnIndex) => (
          <div key={columnImageUrls[0]} className={styles.column}>
            <div className={`${styles.track} ${columnIndex % 2 === 1 ? styles.reverseTrack : ""}`}>
              {[...columnImageUrls, ...columnImageUrls].map((imageUrl, imageIndex) => (
                <div key={`${imageUrl}-${imageIndex}`} className={styles.tile}>
                  <Image src={imageUrl} alt="" width={180} height={180} sizes="180px" className={styles.tileImage} />
                </div>
              ))}
            </div>
          </div>
        ))}
      </div>
      <p className={styles.badge}>
        <span className={styles.badgeDot} aria-hidden="true" />
        Escrow protected
      </p>
      <div className={styles.caption}>
        <p className={styles.captionTitle}>Independent stores. One account.</p>
        <p className={styles.captionBody}>Your payment is held safely until you confirm delivery.</p>
      </div>
      <button
        type="button"
        className={styles.motionButton}
        onClick={() => setPausedByVisitor(!isPaused)}
        aria-label={isPaused ? "Play background animation" : "Pause background animation"}
        aria-pressed={isPaused}
      >
        {isPaused ? <PlayIcon size={14} /> : <PauseIcon size={14} />}
      </button>
    </aside>
  );
}
