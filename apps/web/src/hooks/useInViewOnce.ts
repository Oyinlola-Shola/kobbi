"use client";

import { useEffect, useRef, useState } from "react";

export function useInViewOnce<ElementType extends HTMLElement>(visibleThreshold = 0.35) {
  const elementReference = useRef<ElementType>(null);
  const [hasEnteredView, setHasEnteredView] = useState(false);

  useEffect(() => {
    const element = elementReference.current;
    if (!element || hasEnteredView) {
      return;
    }
    const observer = new IntersectionObserver(
      ([entry]) => {
        if (entry?.isIntersecting) {
          setHasEnteredView(true);
          observer.disconnect();
        }
      },
      { threshold: visibleThreshold },
    );
    observer.observe(element);
    return () => observer.disconnect();
  }, [hasEnteredView, visibleThreshold]);

  return { elementReference, hasEnteredView };
}
