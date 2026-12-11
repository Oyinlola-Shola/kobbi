"use client";

import { useState } from "react";
import { HeartIcon } from "./Icons";
import styles from "./SaveProductButton.module.css";

type SaveProductButtonProps = {
  productTitle: string;
  className?: string;
};

export function SaveProductButton({ productTitle, className = "" }: SaveProductButtonProps) {
  const [isSaved, setIsSaved] = useState(false);

  return (
    <button
      type="button"
      className={`${styles.saveButton} ${isSaved ? styles.saved : ""} ${className}`}
      aria-pressed={isSaved}
      aria-label={isSaved ? `Remove ${productTitle} from saved items` : `Add ${productTitle} to saved items`}
      onClick={() => setIsSaved((wasSaved) => !wasSaved)}
    >
      <HeartIcon isFilled={isSaved} width={18} height={18} />
    </button>
  );
}
