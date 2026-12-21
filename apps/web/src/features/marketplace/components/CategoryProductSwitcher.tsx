"use client";

import Image from "next/image";
import { useCallback, useEffect, useLayoutEffect, useRef, useState, type KeyboardEvent } from "react";
import { ProductCard } from "@/components/products/ProductCard";
import { HorizontalRail } from "@/components/ui/HorizontalRail";
import { useAutoAdvance } from "@/hooks/useAutoAdvance";
import { useHoverOrFocusPause } from "@/hooks/useHoverOrFocusPause";
import { usePrefersReducedMotion } from "@/hooks/usePrefersReducedMotion";
import type { CategoryProductGroup } from "@kobbi/api-contracts";
import homeStyles from "./MarketplaceHome.module.css";
import styles from "./CategoryProductSwitcher.module.css";

type CategoryProductSwitcherProps = {
  groups: CategoryProductGroup[];
};

const autoAdvanceMilliseconds = 4000;
const wordCopyCount = 3;

export function CategoryProductSwitcher({ groups }: CategoryProductSwitcherProps) {
  const groupCount = groups.length;
  const [virtualIndex, setVirtualIndex] = useState(groupCount);
  const [announcement, setAnnouncement] = useState("");
  const viewportReference = useRef<HTMLDivElement>(null);
  const trackReference = useRef<HTMLDivElement>(null);
  const wordReferences = useRef<(HTMLButtonElement | null)[]>([]);
  const animatesNextMove = useRef(false);
  const currentVirtualIndex = useRef(virtualIndex);
  const prefersReducedMotion = usePrefersReducedMotion();
  const { isInteracting, pauseHandlers } = useHoverOrFocusPause();
  const selectedIndex = ((virtualIndex % groupCount) + groupCount) % groupCount;
  const selectedGroup = groups[selectedIndex];

  const moveTrackTo = useCallback((targetVirtualIndex: number, animates: boolean) => {
    const viewport = viewportReference.current;
    const track = trackReference.current;
    const word = wordReferences.current[targetVirtualIndex];
    if (!viewport || !track || !word) {
      return;
    }
    const offset = viewport.clientWidth / 2 - (word.offsetLeft + word.offsetWidth / 2);
    track.style.transition = animates ? "transform 600ms var(--ease-standard)" : "none";
    track.style.transform = `translateX(${offset}px)`;
  }, []);

  const toMiddleCopyIndex = useCallback((index: number) => groupCount + (((index % groupCount) + groupCount) % groupCount), [groupCount]);

  const normalizeIntoMiddleCopy = useCallback(() => {
    const index = currentVirtualIndex.current;
    if (index < groupCount || index >= groupCount * 2) {
      setVirtualIndex(toMiddleCopyIndex(index));
    }
  }, [groupCount, toMiddleCopyIndex]);

  useLayoutEffect(() => {
    currentVirtualIndex.current = virtualIndex;
    moveTrackTo(virtualIndex, animatesNextMove.current);
    animatesNextMove.current = false;
  }, [virtualIndex, moveTrackTo]);

  useEffect(() => {
    const viewport = viewportReference.current;
    if (!viewport) {
      return;
    }
    const resizeObserver = new ResizeObserver(() => moveTrackTo(currentVirtualIndex.current, false));
    resizeObserver.observe(viewport);
    return () => resizeObserver.disconnect();
  }, [moveTrackTo]);

  const goToVirtualIndex = useCallback(
    (targetVirtualIndex: number) => {
      const isOutsideTrack = targetVirtualIndex < 1 || targetVirtualIndex >= groupCount * wordCopyCount - 1;
      animatesNextMove.current = !prefersReducedMotion && !isOutsideTrack;
      setVirtualIndex(prefersReducedMotion || isOutsideTrack ? toMiddleCopyIndex(targetVirtualIndex) : targetVirtualIndex);
    },
    [groupCount, prefersReducedMotion, toMiddleCopyIndex],
  );

  useAutoAdvance(() => goToVirtualIndex(currentVirtualIndex.current + 1), autoAdvanceMilliseconds, !isInteracting && !prefersReducedMotion && groupCount > 1);

  function selectByBuyer(targetVirtualIndex: number) {
    const targetGroup = groups[((targetVirtualIndex % groupCount) + groupCount) % groupCount];
    goToVirtualIndex(targetVirtualIndex);
    setAnnouncement(targetGroup ? `Showing ${targetGroup.categoryName} products` : "");
  }

  function handleTabKeyDown(event: KeyboardEvent<HTMLButtonElement>) {
    const keyMoves: Partial<Record<string, number>> = { ArrowRight: 1, ArrowLeft: -1, Home: -selectedIndex, End: groupCount - 1 - selectedIndex };
    const move = keyMoves[event.key];
    if (move === undefined) {
      return;
    }
    event.preventDefault();
    const nextSelectedIndex = (((selectedIndex + move) % groupCount) + groupCount) % groupCount;
    selectByBuyer(virtualIndex + move);
    wordReferences.current[groupCount + nextSelectedIndex]?.focus({ preventScroll: true });
  }

  if (!selectedGroup) {
    return null;
  }

  return (
    <section className={homeStyles.section} aria-label="Trending product categories" {...pauseHandlers}>
      <div ref={viewportReference} className={styles.wordViewport}>
        <div ref={trackReference} role="tablist" aria-label="Trending product categories" className={styles.wordTrack} onTransitionEnd={(event) => event.target === event.currentTarget && normalizeIntoMiddleCopy()}>
          {Array.from({ length: groupCount * wordCopyCount }, (_, wordIndex) => {
            const group = groups[wordIndex % groupCount];
            const isTab = wordIndex >= groupCount && wordIndex < groupCount * 2;
            const isCentred = wordIndex === virtualIndex;
            const isSelected = isTab && wordIndex % groupCount === selectedIndex;
            return (
              <button
                key={wordIndex}
                ref={(element) => {
                  wordReferences.current[wordIndex] = element;
                }}
                type="button"
                id={isTab ? `category-switcher-tab-${wordIndex % groupCount}` : undefined}
                role={isTab ? "tab" : undefined}
                aria-selected={isTab ? isSelected : undefined}
                aria-controls={isTab ? "category-switcher-panel" : undefined}
                aria-hidden={isTab ? undefined : true}
                tabIndex={isSelected ? 0 : -1}
                className={`${styles.word} ${isCentred ? styles.centredWord : ""}`}
                onClick={() => selectByBuyer(wordIndex)}
                onKeyDown={isTab ? handleTabKeyDown : undefined}
              >
                {group?.categoryName}
              </button>
            );
          })}
        </div>
        <span className={styles.flutedGlass} aria-hidden="true" />
        <span key={selectedIndex} className={styles.featuredImage} aria-hidden="true">
          {selectedGroup.featuredImageUrl && <Image src={selectedGroup.featuredImageUrl} alt="" fill sizes="200px" className={styles.featuredImageInner} />}
        </span>
      </div>
      <p role="status" className="visually-hidden">{announcement}</p>
      <div id="category-switcher-panel" role="tabpanel" aria-labelledby={`category-switcher-tab-${selectedIndex}`}>
        <div key={selectedGroup.categorySlug} className={styles.panelContent}>
          <HorizontalRail resetKey={selectedGroup.categorySlug} controlsCenterTop={96}>
            {selectedGroup.products.map((product) => (
              <ProductCard key={product.id} product={product} width="var(--switcher-card-width)" />
            ))}
          </HorizontalRail>
        </div>
      </div>
    </section>
  );
}
