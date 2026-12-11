"use client";

import { useSyncExternalStore } from "react";
import { MoonIcon, SunIcon } from "./Icons";
import { applyColorTheme, type ColorTheme } from "@/utils/colorTheme";

type ThemeToggleProps = {
  className?: string;
};

const colorThemeChangeEvent = "kobbi-color-theme-change";
const darkColorSchemeQuery = "(prefers-color-scheme: dark)";

function subscribeToColorTheme(onChange: () => void): () => void {
  const mediaQueryList = window.matchMedia(darkColorSchemeQuery);
  mediaQueryList.addEventListener("change", onChange);
  window.addEventListener(colorThemeChangeEvent, onChange);
  return () => {
    mediaQueryList.removeEventListener("change", onChange);
    window.removeEventListener(colorThemeChangeEvent, onChange);
  };
}

function readResolvedColorTheme(): ColorTheme {
  const explicitColorTheme = document.documentElement.dataset.theme;
  if (explicitColorTheme === "light" || explicitColorTheme === "dark") {
    return explicitColorTheme;
  }
  return window.matchMedia(darkColorSchemeQuery).matches ? "dark" : "light";
}

function readColorThemeOnServer(): ColorTheme {
  return "light";
}

export function ThemeToggle({ className = "" }: ThemeToggleProps) {
  const resolvedColorTheme = useSyncExternalStore(subscribeToColorTheme, readResolvedColorTheme, readColorThemeOnServer);
  const nextColorTheme: ColorTheme = resolvedColorTheme === "dark" ? "light" : "dark";

  function switchColorTheme() {
    applyColorTheme(nextColorTheme);
    window.dispatchEvent(new Event(colorThemeChangeEvent));
  }

  return (
    <button type="button" className={className} aria-label={`Switch to ${nextColorTheme} mode`} onClick={switchColorTheme}>
      {resolvedColorTheme === "dark" ? <SunIcon /> : <MoonIcon />}
    </button>
  );
}
