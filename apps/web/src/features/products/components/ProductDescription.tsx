"use client";

import { useState } from "react";
import styles from "./ProductDetailSections.module.css";

type ProductDescriptionProps = {
  description: string;
};

export function ProductDescription({ description }: ProductDescriptionProps) {
  const [isExpanded, setIsExpanded] = useState(false);
  const isLong = description.length > 220;
  return (
    <div className={styles.description}>
      <p className={isLong && !isExpanded ? styles.clampedText : undefined}>{description}</p>
      {isLong ? (
        <button type="button" className={styles.pillButton} aria-expanded={isExpanded} onClick={() => setIsExpanded((wasExpanded) => !wasExpanded)}>
          {isExpanded ? "Read less" : "Read more"}
        </button>
      ) : null}
    </div>
  );
}
