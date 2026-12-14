export type ColorTheme = "light" | "dark";
export type DisplayMode = ColorTheme | "system";

export const colorThemeStorageKey = "kobbi-color-theme";
export const colorThemeChangeEvent = "kobbi-color-theme-change";

export const colorThemeInitializationScript = `try{var t=localStorage.getItem("${colorThemeStorageKey}");if(t==="light"||t==="dark"){document.documentElement.dataset.theme=t}}catch(e){}`;

export function applyColorTheme(colorTheme: DisplayMode): void {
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
