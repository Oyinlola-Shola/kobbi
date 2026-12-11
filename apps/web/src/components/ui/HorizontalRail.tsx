"use client";

import { useCallback, useEffect, useRef, useState, type ReactNode } from "react";
import { usePrefersReducedMotion } from "@/hooks/usePrefersReducedMotion";
import { ChevronLeftIcon, ChevronRightIcon } from "./Icons";
import styles from "./HorizontalRail.module.css";

type HorizontalRailProps = {
  children: ReactNode;
  resetKey?: string;
  loopsAtEnd?: boolean;
  gap?: number;
  className?: string;
};

const scrollEdgeTolerance = 4;

export function HorizontalRail({ children, resetKey, loopsAtEnd = false, gap = 8, className = "" }: HorizontalRailProps) {
  const scrollerReference = useRef<HTMLDivElement>(null);
  const prefersReducedMotion = usePrefersReducedMotion();
  const [canScrollPrevious, setCanScrollPrevious] = useState(false);
  const [canScrollNext, setCanScrollNext] = useState(false);

  const updateScrollAvailability = useCallback(() => {
    const scroller = scrollerReference.current;
    if (!scroller) {
      return;
    }
    const maximumScrollLeft = scroller.scrollWidth - scroller.clientWidth;
    setCanScrollPrevious(scroller.scrollLeft > scrollEdgeTolerance);
    setCanScrollNext(scroller.scrollLeft < maximumScrollLeft - scrollEdgeTolerance);
  }, []);

  useEffect(() => {
    const scroller = scrollerReference.current;
    if (!scroller) {
      return;
    }
    updateScrollAvailability();
    const resizeObserver = new ResizeObserver(updateScrollAvailability);
    resizeObserver.observe(scroller);
    return () => resizeObserver.disconnect();
  }, [updateScrollAvailability]);

  useEffect(() => {
    scrollerReference.current?.scrollTo({ left: 0 });
  }, [resetKey]);

  function scrollByPage(direction: 1 | -1) {
    const scroller = scrollerReference.current;
    if (!scroller) {
      return;
    }
    const behavior = prefersReducedMotion ? "auto" : "smooth";
    if (direction === 1 && loopsAtEnd && !canScrollNext) {
      scroller.scrollTo({ left: 0, behavior });
      return;
    }
    scroller.scrollBy({ left: direction * scroller.clientWidth * 0.85, behavior });
  }

  const showsNextButton = canScrollNext || (loopsAtEnd && canScrollPrevious);

  return (
    <div className={`${styles.rail} ${className}`}>
      <div ref={scrollerReference} className={styles.scroller} style={{ gap }} onScroll={updateScrollAvailability}>
        {children}
      </div>
      {canScrollPrevious ? (
        <button type="button" className={`${styles.control} ${styles.previous}`} aria-label="Go to the previous item" onClick={() => scrollByPage(-1)}>
          <ChevronLeftIcon />
        </button>
      ) : null}
      {showsNextButton ? (
        <button type="button" className={`${styles.control} ${styles.next}`} aria-label="Go to the next item" onClick={() => scrollByPage(1)}>
          <ChevronRightIcon />
        </button>
      ) : null}
    </div>
  );
}
