import type { UserDisplayTheme } from "@kobbi/api-contracts";

export const colorThemeStorageKey = "kobbi-color-theme";
export const colorThemeChangeEvent = "kobbi-color-theme-change";
export const colorThemeOptions: { value: UserDisplayTheme; label: string }[] = [
  { value: "system", label: "System default" },
  { value: "light", label: "Light" },
  { value: "dark", label: "Dark" },
];
export const colorThemeInitializationScript = `try{var t=localStorage.getItem("${colorThemeStorageKey}");if(t==="light"||t==="dark"){document.documentElement.dataset.theme=t}}catch(e){}`;
