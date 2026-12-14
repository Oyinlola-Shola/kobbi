import type { UserDisplayTheme } from "@kobbi/api-contracts";
import { colorThemeChangeEvent, colorThemeStorageKey } from "@/constants/colorTheme";

export function applyColorTheme(colorTheme: UserDisplayTheme): void {
  if (colorTheme === "system") {
    delete document.documentElement.dataset.theme;
  } else {
    document.documentElement.dataset.theme = colorTheme;
  }
  try {
    if (colorTheme === "system") {
      window.localStorage.removeItem(colorThemeStorageKey);
    } else {
      window.localStorage.setItem(colorThemeStorageKey, colorTheme);
    }
  } catch {
    window.dispatchEvent(new Event(colorThemeChangeEvent));
    return;
  }
  window.dispatchEvent(new Event(colorThemeChangeEvent));
}
