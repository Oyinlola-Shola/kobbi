import type { StoreThemeTemplateKey } from "@kobbi/api-contracts";

export type StoreThemeTemplate = {
  key: StoreThemeTemplateKey;
  name: string;
  description: string;
  bannerLayout: "centered" | "split" | "fullBleed" | "plain" | "stacked";
  usesStoreTint: boolean;
  colors: { page: string; surface: string; text: string; mutedText: string; border: string; chip: string };
  typography: { headingFamily: "sans" | "serif" | "rounded"; headingWeight: number; isUppercase: boolean; headingLetterSpacing: number };
  radii: { card: number; image: number; chip: number };
  productCardStyle: "framed" | "borderless" | "tile";
};

export const storeThemeTemplates: Record<StoreThemeTemplateKey, StoreThemeTemplate> = {
  classic: {
    key: "classic", name: "Classic", description: "A tinted frame, a centred wordmark, and glass chips.", bannerLayout: "centered", usesStoreTint: true,
    colors: { page: "#f2efe9", surface: "#ffffff", text: "#000000", mutedText: "rgba(0, 0, 0, 0.56)", border: "rgba(5, 41, 77, 0.1)", chip: "rgba(255, 255, 255, 0.72)" },
    typography: { headingFamily: "sans", headingWeight: 700, isUppercase: false, headingLetterSpacing: -1 },
    radii: { card: 20, image: 20, chip: 999 }, productCardStyle: "framed",
  },
  editorial: {
    key: "editorial", name: "Editorial", description: "Cream pages, serif headlines, and a magazine-style split banner.", bannerLayout: "split", usesStoreTint: false,
    colors: { page: "#f6f1e9", surface: "#fffdf8", text: "#1d1a16", mutedText: "#6f665a", border: "rgba(29, 26, 22, 0.12)", chip: "#efe7da" },
    typography: { headingFamily: "serif", headingWeight: 500, isUppercase: false, headingLetterSpacing: -1.5 },
    radii: { card: 6, image: 4, chip: 4 }, productCardStyle: "borderless",
  },
  bold: {
    key: "bold", name: "Bold", description: "A dark canvas, oversized uppercase type, and a bright accent.", bannerLayout: "fullBleed", usesStoreTint: false,
    colors: { page: "#0f0f10", surface: "#1b1b1d", text: "#ffffff", mutedText: "rgba(255, 255, 255, 0.62)", border: "rgba(255, 255, 255, 0.12)", chip: "#232326" },
    typography: { headingFamily: "sans", headingWeight: 800, isUppercase: true, headingLetterSpacing: -2 },
    radii: { card: 8, image: 6, chip: 8 }, productCardStyle: "tile",
  },
  minimal: {
    key: "minimal", name: "Minimal", description: "White space, small type, and no banner image.", bannerLayout: "plain", usesStoreTint: false,
    colors: { page: "#ffffff", surface: "#ffffff", text: "#111111", mutedText: "#8a8a8a", border: "#ececec", chip: "#ffffff" },
    typography: { headingFamily: "sans", headingWeight: 500, isUppercase: false, headingLetterSpacing: -0.5 },
    radii: { card: 0, image: 0, chip: 0 }, productCardStyle: "borderless",
  },
  playful: {
    key: "playful", name: "Playful", description: "Pastel colour, very round corners, and a sticker-style name.", bannerLayout: "stacked", usesStoreTint: false,
    colors: { page: "#fdf4f7", surface: "#ffffff", text: "#1e1b2e", mutedText: "#6b6680", border: "rgba(30, 27, 46, 0.08)", chip: "#ffffff" },
    typography: { headingFamily: "rounded", headingWeight: 800, isUppercase: false, headingLetterSpacing: -1 },
    radii: { card: 32, image: 28, chip: 999 }, productCardStyle: "tile",
  },
};

export const storeThemeTemplateKeys = Object.keys(storeThemeTemplates) as StoreThemeTemplateKey[];

export const storeAccentSwatches = ["#0b8a6b", "#3c4b8c", "#c2547a", "#ff5a1f", "#d2691e", "#5d8a3a", "#8a6a3f", "#1f2933", "#7a3fa0", "#2fd17a"];
