"use client";

import Image from "next/image";
import Link from "next/link";
import { useCallback, useRef, useState, type CSSProperties } from "react";
import { PauseIcon, PlayIcon } from "@/components/ui/Icons";
import { useAutoAdvance } from "@/hooks/useAutoAdvance";
import { useHoverOrFocusPause } from "@/hooks/useHoverOrFocusPause";
import { usePrefersReducedMotion } from "@/hooks/usePrefersReducedMotion";
import type { HeroSlide } from "../types/marketplaceHomeTypes";
import controlStyles from "./HeroCarouselControls.module.css";
import styles from "./HeroCarousel.module.css";

type HeroCarouselProps = {
  slides: HeroSlide[];
};

const slideDurationMilliseconds = 6000;

function isSwipeTrack(track: HTMLUListElement): boolean {
  return getComputedStyle(track).overflowX !== "hidden";
}

export function HeroCarousel({ slides }: HeroCarouselProps) {
  const trackReference = useRef<HTMLUListElement>(null);
  const [activeSlideIndex, setActiveSlideIndex] = useState(0);
  const [isPausedByBuyer, setIsPausedByBuyer] = useState(false);
  const { isInteracting, pauseHandlers } = useHoverOrFocusPause();
  const prefersReducedMotion = usePrefersReducedMotion();
  const isRotating = slides.length > 1 && !isPausedByBuyer && !isInteracting && !prefersReducedMotion;

  const scrollToSlide = useCallback((slideIndex: number) => {
    setActiveSlideIndex(slideIndex);
    const track = trackReference.current;
    const slide = track?.children[slideIndex] as HTMLElement | undefined;
    if (!track || !slide || !isSwipeTrack(track)) {
      return;
    }
    track.scrollTo({ left: slide.offsetLeft - (track.clientWidth - slide.clientWidth) / 2, behavior: "smooth" });
  }, []);

  useAutoAdvance(() => scrollToSlide((activeSlideIndex + 1) % slides.length), slideDurationMilliseconds, isRotating);

  function updateActiveSlideFromScroll() {
    const track = trackReference.current;
    if (!track || !isSwipeTrack(track)) {
      return;
    }
    const trackCenter = track.scrollLeft + track.clientWidth / 2;
    const distances = Array.from(track.children, (slide) => Math.abs((slide as HTMLElement).offsetLeft + (slide as HTMLElement).clientWidth / 2 - trackCenter));
    setActiveSlideIndex(distances.indexOf(Math.min(...distances)));
  }

  const slideControls = (
    <div className={controlStyles.dotsAndPause}>
      <div role="group" aria-label="Choose a featured campaign" className={controlStyles.dots}>
        {slides.map((slide, slideIndex) => (
          <button key={slide.id} type="button" aria-label={`Go to slide ${slideIndex + 1}`} aria-current={slideIndex === activeSlideIndex ? "true" : undefined} className={controlStyles.dotButton} onClick={() => scrollToSlide(slideIndex)}>
            <span className={`${controlStyles.dot} ${slideIndex === activeSlideIndex ? controlStyles.activeDot : ""}`}>
              {slideIndex === activeSlideIndex ? <span key={activeSlideIndex} className={controlStyles.dotProgress} style={{ animationDuration: `${slideDurationMilliseconds}ms`, animationPlayState: isRotating ? "running" : "paused" }} /> : null}
            </span>
          </button>
        ))}
      </div>
      <button type="button" className={controlStyles.pauseButton} aria-label={isPausedByBuyer ? "Play" : "Pause"} onClick={() => setIsPausedByBuyer((wasPaused) => !wasPaused)}>
        {isPausedByBuyer ? <PlayIcon size={14} /> : <PauseIcon size={14} />}
      </button>
    </div>
  );

  return (
    <section className={styles.carousel} aria-roledescription="carousel" aria-label="Featured campaigns" {...pauseHandlers}>
      <ul ref={trackReference} className={styles.track} style={{ "--active-slide-index": activeSlideIndex } as CSSProperties} onScroll={updateActiveSlideFromScroll}>
        {slides.map((slide, slideIndex) => {
          const isActive = slideIndex === activeSlideIndex;
          return (
            <li key={slide.id} className={`${styles.slide} ${isActive ? styles.activeSlide : ""}`} aria-roledescription="slide" aria-label={`${slideIndex + 1} of ${slides.length}`} aria-hidden={!isActive}>
              <div className={styles.slideFrame}>
                <Image src={slide.imageUrl} alt="" fill priority={slideIndex === 0} loading={slideIndex === 0 ? undefined : "eager"} sizes="(max-width: 767px) 300px, 1216px" className={styles.slideImage} />
                <span className={styles.scrim} aria-hidden="true" />
                <Link href={slide.callToActionHref} className={styles.slideLink} tabIndex={-1} aria-hidden="true" />
                <div className={styles.slideContent}>
                  <h2 className={styles.headline}>{slide.headline}</h2>
                  <p className={styles.supportingText}>{slide.supportingText}</p>
                  <div className={styles.actionRow}>
                    <Link href={slide.callToActionHref} className={`${styles.callToAction} ${styles[slide.callToActionTone]}`} tabIndex={isActive ? 0 : -1}>
                      {slide.callToActionLabel}
                    </Link>
                    {isActive ? <div className={controlStyles.desktopControls}>{slideControls}</div> : null}
                  </div>
                </div>
              </div>
            </li>
          );
        })}
      </ul>
      <div className={controlStyles.mobileControls}>{slideControls}</div>
    </section>
  );
}
