"use client";

import { useId, useState, type ReactNode } from "react";
import { ChevronDownIcon } from "@/components/ui/Icons";
import styles from "./ProductAccordionSection.module.css";

type ProductAccordionSectionProps = {
  sectionIdentifier: string;
  title: string;
  trailing?: ReactNode;
  isInitiallyOpen?: boolean;
  children: ReactNode;
};

export function ProductAccordionSection({ sectionIdentifier, title, trailing, isInitiallyOpen = true, children }: ProductAccordionSectionProps) {
  const [isOpen, setIsOpen] = useState(isInitiallyOpen);
  const regionIdentifier = useId();
  return (
    <section id={sectionIdentifier} className={styles.section}>
      <h2 className={styles.heading}>
        <button type="button" className={styles.trigger} aria-expanded={isOpen} aria-controls={regionIdentifier} onClick={() => setIsOpen((wasOpen) => !wasOpen)}>
          <span className={styles.title}>{title}</span>
          {trailing ? <span className={styles.trailing}>{trailing}</span> : null}
          <ChevronDownIcon size={20} className={`${styles.chevron} ${isOpen ? styles.chevronOpen : ""}`} />
        </button>
      </h2>
      <div id={regionIdentifier} role="region" aria-label={title} className={`${styles.region} ${isOpen ? styles.regionOpen : ""}`} inert={!isOpen}>
        <div className={styles.regionInner}>{children}</div>
      </div>
    </section>
  );
}
