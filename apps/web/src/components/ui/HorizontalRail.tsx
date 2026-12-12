"use client";

import { useCallback, useEffect, useRef, useState, type CSSProperties, type ReactNode } from "react";
import { usePrefersReducedMotion } from "@/hooks/usePrefersReducedMotion";
import { ChevronLeftIcon, ChevronRightIcon } from "./Icons";
import styles from "./HorizontalRail.module.css";

type HorizontalRailProps = {
  children: ReactNode;
  gap?: number;
  controlsCenterTop?: number;
  resetKey?: string;
  loopsAtEnd?: boolean;
  edgePadding?: string;
  controlVariant?: "large" | "small";
  className?: string;
};

const scrollEdgeTolerance = 4;

export function HorizontalRail({ children, gap = 8, controlsCenterTop, resetKey, loopsAtEnd = false, edgePadding = "var(--page-edge)", controlVariant = "large", className = "" }: HorizontalRailProps) {
  const scrollerReference = useRef<HTMLDivElement>(null);
  const prefersReducedMotion = usePrefersReducedMotion();
  const [canScrollPrevious, setCanScrollPrevious] = useState(false);
  const [canScrollNext, setCanScrollNext] = useState(false);

  const updateScrollAvailability = useCallback(() => {
    const scroller = scrollerReference.current;
    if (!scroller) {
      return;
    }
    setCanScrollPrevious(scroller.scrollLeft > scrollEdgeTolerance);
    setCanScrollNext(scroller.scrollLeft < scroller.scrollWidth - scroller.clientWidth - scrollEdgeTolerance);
  }, []);

  useEffect(() => {
    const scroller = scrollerReference.current;
    if (!scroller) {
      return;
    }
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
    scroller.scrollBy({ left: direction * (scroller.clientWidth - 160), behavior });
  }

  const controlStyle: CSSProperties = controlsCenterTop === undefined ? {} : { top: controlsCenterTop };
  const scrollerStyle = { gap, "--rail-edge-padding": edgePadding } as CSSProperties;

  return (
    <div className={`${styles.rail} ${className}`}>
      <div ref={scrollerReference} className={styles.scroller} style={scrollerStyle} onScroll={updateScrollAvailability}>
        {children}
      </div>
      {canScrollPrevious ? (
        <button type="button" className={`${styles.control} ${styles[controlVariant]} ${styles.previous}`} style={controlStyle} aria-label="Go to the previous item" onClick={() => scrollByPage(-1)}>
          <ChevronLeftIcon />
        </button>
      ) : null}
      {canScrollNext || (loopsAtEnd && canScrollPrevious) ? (
        <button type="button" className={`${styles.control} ${styles[controlVariant]} ${styles.next}`} style={controlStyle} aria-label="Go to the next item" onClick={() => scrollByPage(1)}>
          <ChevronRightIcon />
        </button>
      ) : null}
    </div>
  );
}
