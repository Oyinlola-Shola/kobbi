import type { StoreColorThemeKey } from "@kobbi/api-contracts";

export type StoreColorTheme = {
  key: StoreColorThemeKey;
  name: string;
  accent: string;
  mood: string;
  recommendedCategorySlugs: string[];
};

type StoreColorThemeInput = [key: StoreColorThemeKey, name: string, accent: string, mood: string, recommendedCategorySlugs: string[]];

const storeColorThemeInputs: StoreColorThemeInput[] = [
  ["blush", "Blush", "#d6457a", "Soft pink for beauty and womenswear", ["women", "beauty"]],
  ["rosewater", "Rosewater", "#e07a95", "Gentle rose for skin care and little ones", ["beauty", "women", "baby-and-toddler"]],
  ["peony", "Peony", "#c2185b", "Deep pink for bold fashion", ["women", "beauty"]],
  ["lavender", "Lavender", "#8a6fd1", "Calm lilac for self-care and gifts", ["beauty", "women", "baby-and-toddler"]],
  ["plum", "Plum", "#7b2d6b", "Rich plum for evening wear and fragrance", ["women", "beauty"]],
  ["coral", "Coral", "#ff6f61", "Warm coral for playful fashion and toys", ["women", "toys-and-games", "beauty"]],
  ["sage", "Sage", "#6b8f71", "Muted green for home, plants, and wellness", ["home", "food-and-drinks", "beauty"]],
  ["forest", "Forest", "#1f6f4a", "Deep green for sport and the outdoors", ["sporting-goods", "fitness-and-nutrition", "home"]],
  ["mint", "Mint", "#3fb68b", "Fresh green for health, food, and babies", ["fitness-and-nutrition", "food-and-drinks", "baby-and-toddler"]],
  ["emerald", "Emerald", "#0b8a6b", "Kobbi's own green, at home anywhere", ["home", "men", "food-and-drinks", "pet-supplies"]],
  ["olive", "Olive", "#7a7d2e", "Earthy green for kitchens and pantries", ["food-and-drinks", "home", "men"]],
  ["ocean", "Ocean", "#1f6fb2", "Clear blue for menswear and sport", ["men", "sporting-goods"]],
  ["denim", "Denim", "#3c4b8c", "Washed indigo for everyday fashion", ["men", "women"]],
  ["sky", "Sky", "#3aa0d8", "Light blue for kids, toys, and pets", ["baby-and-toddler", "toys-and-games", "pet-supplies"]],
  ["midnight", "Midnight", "#1d2a4d", "Navy for watches, tech, and tailoring", ["men"]],
  ["terracotta", "Terracotta", "#c4623a", "Clay red for decor and handmade goods", ["home", "food-and-drinks"]],
  ["sand", "Sand", "#b08a5a", "Warm neutral for leather, linen, and wood", ["home", "men", "women"]],
  ["citrus", "Citrus", "#f28c28", "Bright orange for food, sport, and sneakers", ["food-and-drinks", "sporting-goods", "fitness-and-nutrition"]],
  ["sunflower", "Sunflower", "#e5b000", "Sunny yellow for toys and family stores", ["toys-and-games", "baby-and-toddler", "food-and-drinks"]],
  ["charcoal", "Charcoal", "#2b2d31", "Quiet grey for minimal, design-led stores", ["men", "home", "sporting-goods"]],
];

export const storeColorThemes: Record<StoreColorThemeKey, StoreColorTheme> = Object.fromEntries(
  storeColorThemeInputs.map(([key, name, accent, mood, recommendedCategorySlugs]) => [key, { key, name, accent, mood, recommendedCategorySlugs }]),
) as Record<StoreColorThemeKey, StoreColorTheme>;

export const storeColorThemeKeys = storeColorThemeInputs.map(([key]) => key);

export function listStoreColorThemesForCategory(categorySlug: string): StoreColorTheme[] {
  return storeColorThemeKeys.map((key) => storeColorThemes[key]).filter((colorTheme) => colorTheme.recommendedCategorySlugs.includes(categorySlug));
}
