"use client";

import { useState, type FocusEvent } from "react";

export function useHoverOrFocusPause() {
  const [isHovered, setIsHovered] = useState(false);
  const [isFocused, setIsFocused] = useState(false);

  const pauseHandlers = {
    onMouseEnter: () => setIsHovered(true),
    onMouseLeave: () => setIsHovered(false),
    onFocus: () => setIsFocused(true),
    onBlur: (event: FocusEvent<HTMLElement>) => {
      if (!event.currentTarget.contains(event.relatedTarget as Node | null)) {
        setIsFocused(false);
      }
    },
  };

  return { isInteracting: isHovered || isFocused, pauseHandlers };
}
