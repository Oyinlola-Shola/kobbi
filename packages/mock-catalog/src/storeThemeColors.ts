import type { StoreAppearance } from "@kobbi/api-contracts";
import { storeColorThemes } from "./storeColorThemes";
import { storeThemeTemplates, type StoreThemeTemplate } from "./storeThemes";

export type StoreThemeColors = {
  page: string;
  surface: string;
  text: string;
  mutedText: string;
  border: string;
  chip: string;
  accent: string;
  accentContrast: string;
  isDark: boolean;
};

function parseHex(hexColor: string): [number, number, number] {
  const value = Number.parseInt(hexColor.replace("#", ""), 16);
  return [(value >> 16) & 255, (value >> 8) & 255, value & 255];
}

export function mixHexColors(firstColor: string, secondColor: string, firstColorShare: number): string {
  const first = parseHex(firstColor);
  const second = parseHex(secondColor);
  return `#${first.map((channel, index) => Math.round(channel * firstColorShare + (second[index] ?? 0) * (1 - firstColorShare)).toString(16).padStart(2, "0")).join("")}`;
}

export function readableTextColor(backgroundColor: string): "#000000" | "#ffffff" {
  const [red, green, blue] = parseHex(backgroundColor).map((channel) => {
    const normalized = channel / 255;
    return normalized <= 0.03928 ? normalized / 12.92 : ((normalized + 0.055) / 1.055) ** 2.4;
  }) as [number, number, number];
  return 0.2126 * red + 0.7152 * green + 0.0722 * blue > 0.4 ? "#000000" : "#ffffff";
}

function colorsForTone(template: StoreThemeTemplate, accent: string): Omit<StoreThemeColors, "accent" | "accentContrast" | "isDark"> {
  if (template.surfaceTone === "dark") {
    return { page: mixHexColors(accent, "#0f0f10", 0.1), surface: mixHexColors(accent, "#1b1b1d", 0.12), text: "#ffffff", mutedText: "#a9a9ae", border: mixHexColors(accent, "#2c2c30", 0.15), chip: mixHexColors(accent, "#232326", 0.14) };
  }
  if (template.surfaceTone === "white") {
    return { page: "#ffffff", surface: "#ffffff", text: "#111111", mutedText: "#8a8a8a", border: "#ececec", chip: "#ffffff" };
  }
  if (template.surfaceTone === "cream") {
    const text = mixHexColors(accent, "#1b1a17", 0.18);
    return { page: mixHexColors(accent, "#f8f3ea", 0.07), surface: "#fffdf8", text, mutedText: mixHexColors(text, "#f8f3ea", 0.6), border: mixHexColors(accent, "#e6ddd0", 0.12), chip: mixHexColors(accent, "#efe7da", 0.1) };
  }
  const page = mixHexColors(accent, "#ffffff", template.tintStrength);
  const text = mixHexColors(accent, "#15131a", 0.12);
  return { page, surface: "#ffffff", text, mutedText: mixHexColors(text, page, 0.58), border: mixHexColors(accent, "#ffffff", 0.26), chip: mixHexColors(accent, "#ffffff", 0.06) };
}

export function resolveStoreThemeColors(appearance: StoreAppearance): StoreThemeColors {
  const template = storeThemeTemplates[appearance.themeTemplate] ?? storeThemeTemplates.classic;
  const baseAccent = (storeColorThemes[appearance.colorTheme] ?? storeColorThemes.emerald).accent;
  const isDark = template.surfaceTone === "dark";
  const accent = isDark && readableTextColor(baseAccent) === "#ffffff" ? mixHexColors(baseAccent, "#ffffff", 0.72) : baseAccent;
  return { ...colorsForTone(template, accent), accent, accentContrast: readableTextColor(accent), isDark };
}
