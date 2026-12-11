"use client";

import Image from "next/image";
import Link from "next/link";
import { useState } from "react";
import { PauseIcon, PlayIcon } from "@/components/ui/Icons";
import { useAutoAdvance } from "@/hooks/useAutoAdvance";
import { useHoverOrFocusPause } from "@/hooks/useHoverOrFocusPause";
import { usePrefersReducedMotion } from "@/hooks/usePrefersReducedMotion";
import type { HeroSlide } from "../types/marketplaceHomeTypes";
import styles from "./HeroCarousel.module.css";

type HeroCarouselProps = {
  slides: HeroSlide[];
};

const slideDurationMilliseconds = 6000;

export function HeroCarousel({ slides }: HeroCarouselProps) {
  const [activeSlideIndex, setActiveSlideIndex] = useState(0);
  const [isPausedByBuyer, setIsPausedByBuyer] = useState(false);
  const { isInteracting, pauseHandlers } = useHoverOrFocusPause();
  const prefersReducedMotion = usePrefersReducedMotion();
  const isRotating = slides.length > 1 && !isPausedByBuyer && !isInteracting && !prefersReducedMotion;
  const activeSlide = slides[activeSlideIndex];

  useAutoAdvance(() => setActiveSlideIndex((previousIndex) => (previousIndex + 1) % slides.length), slideDurationMilliseconds, isRotating);

  if (!activeSlide) {
    return null;
  }

  return (
    <section className={styles.carousel} aria-roledescription="carousel" aria-label="Featured campaigns" {...pauseHandlers}>
      <ul className={styles.slideList}>
        {slides.map((slide, slideIndex) => {
          const isActive = slideIndex === activeSlideIndex;
          return (
            <li key={slide.id} className={`${styles.slide} ${isActive ? styles.activeSlide : ""}`} aria-roledescription="slide" aria-label={`${slideIndex + 1} of ${slides.length}`} aria-hidden={!isActive} inert={!isActive}>
              <Image src={slide.imageUrl} alt="" fill priority={slideIndex === 0} sizes="100vw" className={styles.slideImage} />
              <Link href={slide.callToActionHref} className={styles.slideLink}>
                <h2 className={styles.headline}>{slide.headline}</h2>
                <p className={styles.supportingText}>{slide.supportingText}</p>
              </Link>
            </li>
          );
        })}
      </ul>
      <div className={styles.controls}>
        <Link href={activeSlide.callToActionHref} className={styles.callToAction}>
          {activeSlide.callToActionLabel}
        </Link>
        <div role="group" aria-label="Choose a featured campaign" className={styles.dots}>
          {slides.map((slide, slideIndex) => (
            <button
              key={slide.id}
              type="button"
              aria-label={`Go to slide ${slideIndex + 1}`}
              aria-current={slideIndex === activeSlideIndex ? "true" : undefined}
              className={`${styles.dot} ${slideIndex === activeSlideIndex ? styles.activeDot : ""}`}
              onClick={() => setActiveSlideIndex(slideIndex)}
            >
              {slideIndex === activeSlideIndex ? <span key={activeSlideIndex} className={styles.dotProgress} style={{ animationDuration: `${slideDurationMilliseconds}ms`, animationPlayState: isRotating ? "running" : "paused" }} /> : null}
            </button>
          ))}
        </div>
        <button type="button" className={styles.pauseButton} aria-label={isPausedByBuyer ? "Play" : "Pause"} onClick={() => setIsPausedByBuyer((wasPaused) => !wasPaused)}>
          {isPausedByBuyer ? <PlayIcon width={14} height={14} /> : <PauseIcon width={14} height={14} />}
        </button>
      </div>
    </section>
  );
}
