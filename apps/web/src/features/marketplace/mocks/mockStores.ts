import type { StoreSummary } from "../types/marketplaceHomeTypes";
import { mockPhotographUrl } from "./mockImageUrls";

function createMockStore(slug: string, name: string, accentColor: string, rating: number | null, reviewCount: number | null): StoreSummary {
  return { slug, name, coverImageUrl: mockPhotographUrl(`store-${slug}`, 660, 1000), accentColor, rating, reviewCount };
}

export const mockStores = {
  glowLagos: createMockStore("glow-lagos", "Glow Lagos", "#8a5a4a", 4.7, 24400),
  adireAtelier: createMockStore("adire-atelier", "Adire Atelier", "#2f3e5c", 4.8, 71100),
  ekoKicks: createMockStore("eko-kicks", "Eko Kicks", "#3d3d3d", 4.6, 210700),
  scentOfIbadan: createMockStore("scent-of-ibadan", "Scent of Ibadan", "#6b5640", 4.9, 106000),
  kolaTimepieces: createMockStore("kola-timepieces", "Kola Timepieces", "#28313a", 4.5, 31500),
  shadeHouse: createMockStore("shade-house", "Shade House", "#5d6b4f", 4.4, 82400),
  tailorAndThread: createMockStore("tailor-and-thread", "Tailor & Thread", "#4a3b31", 4.9, 462800),
  ojaHome: createMockStore("oja-home", "Ọjà Home", "#7a5b33", 4.7, 16000),
  lekkiLiving: createMockStore("lekki-living", "Lekki Living", "#6e7a63", 4.6, 5700),
  abujaKitchen: createMockStore("abuja-kitchen-co", "Abuja Kitchen Co.", "#3e3a36", 3.9, 12100),
  mamaPutPantry: createMockStore("mama-put-pantry", "Mama Put Pantry", "#7d4b2a", 4.6, 21200),
  iluSports: createMockStore("ilu-sports", "Ìlú Sports", "#2e4a3f", 4.5, 33800),
  littleLagos: createMockStore("little-lagos", "Little Lagos", "#8b6f63", null, null),
} satisfies Record<string, StoreSummary>;
