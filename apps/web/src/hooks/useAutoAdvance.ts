"use client";

import { useEffect, useRef } from "react";

export function useAutoAdvance(onAdvance: () => void, intervalMilliseconds: number, isRunning: boolean): void {
  const latestOnAdvance = useRef(onAdvance);

  useEffect(() => {
    latestOnAdvance.current = onAdvance;
  }, [onAdvance]);

  useEffect(() => {
    if (!isRunning) {
      return;
    }
    const intervalIdentifier = window.setInterval(() => latestOnAdvance.current(), intervalMilliseconds);
    return () => window.clearInterval(intervalIdentifier);
  }, [intervalMilliseconds, isRunning]);
}
