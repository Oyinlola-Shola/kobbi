import type { StoreThemeTemplateKey } from "@kobbi/api-contracts";

export type StoreThemeTemplate = {
  key: StoreThemeTemplateKey;
  name: string;
  description: string;
  bannerLayout: "centered" | "split" | "fullBleed" | "plain" | "stacked";
  surfaceTone: "tinted" | "cream" | "dark" | "white";
  tintStrength: number;
  typography: { headingFamily: "sans" | "serif" | "rounded"; headingWeight: number; isUppercase: boolean; headingLetterSpacing: number };
  radii: { card: number; image: number; chip: number };
  productCardStyle: "framed" | "borderless" | "tile";
};

export const storeThemeTemplates: Record<StoreThemeTemplateKey, StoreThemeTemplate> = {
  classic: {
    key: "classic", name: "Classic", description: "A tinted frame, a centred wordmark, and glass chips.", bannerLayout: "centered", surfaceTone: "tinted", tintStrength: 0.16,
    typography: { headingFamily: "sans", headingWeight: 700, isUppercase: false, headingLetterSpacing: -1 },
    radii: { card: 20, image: 20, chip: 999 }, productCardStyle: "framed",
  },
  editorial: {
    key: "editorial", name: "Editorial", description: "Cream pages, serif headlines, and a magazine-style split banner.", bannerLayout: "split", surfaceTone: "cream", tintStrength: 0,
    typography: { headingFamily: "serif", headingWeight: 500, isUppercase: false, headingLetterSpacing: -1.5 },
    radii: { card: 6, image: 4, chip: 4 }, productCardStyle: "borderless",
  },
  bold: {
    key: "bold", name: "Bold", description: "A dark canvas, oversized uppercase type, and a bright accent.", bannerLayout: "fullBleed", surfaceTone: "dark", tintStrength: 0,
    typography: { headingFamily: "sans", headingWeight: 800, isUppercase: true, headingLetterSpacing: -2 },
    radii: { card: 8, image: 6, chip: 8 }, productCardStyle: "tile",
  },
  minimal: {
    key: "minimal", name: "Minimal", description: "White space, small type, and no banner image.", bannerLayout: "plain", surfaceTone: "white", tintStrength: 0,
    typography: { headingFamily: "sans", headingWeight: 500, isUppercase: false, headingLetterSpacing: -0.5 },
    radii: { card: 0, image: 0, chip: 0 }, productCardStyle: "borderless",
  },
  playful: {
    key: "playful", name: "Playful", description: "Pastel colour, very round corners, and a sticker-style name.", bannerLayout: "stacked", surfaceTone: "tinted", tintStrength: 0.2,
    typography: { headingFamily: "rounded", headingWeight: 800, isUppercase: false, headingLetterSpacing: -1 },
    radii: { card: 32, image: 28, chip: 999 }, productCardStyle: "tile",
  },
};

export const storeThemeTemplateKeys = Object.keys(storeThemeTemplates) as StoreThemeTemplateKey[];
