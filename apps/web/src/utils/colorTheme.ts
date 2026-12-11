export type ColorTheme = "light" | "dark";

export const colorThemeStorageKey = "kobbi-color-theme";

export const colorThemeInitializationScript = `try{var t=localStorage.getItem("${colorThemeStorageKey}");if(t==="light"||t==="dark"){document.documentElement.dataset.theme=t}}catch(e){}`;

export function applyColorTheme(colorTheme: ColorTheme): void {
  document.documentElement.dataset.theme = colorTheme;
  try {
    window.localStorage.setItem(colorThemeStorageKey, colorTheme);
  } catch {
    return;
  }
}
