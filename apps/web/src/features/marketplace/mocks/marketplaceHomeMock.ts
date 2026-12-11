import type {
  CuratedCollection,
  DiscoverHeadlineImage,
  HeroSlide,
  MarketplaceHome,
  SpotlightGroup,
  StoreCartSummary,
} from "../types/marketplaceHomeTypes";
import { createMockProduct } from "./createMockProduct";
import { mockCategoryProductGroups, mockHomeCategoryStoreRail, mockTrendingStores } from "./mockDiscoveryRails";
import { mockPhotographUrl } from "./mockImageUrls";
import { mockProductCatalog } from "./mockProductCatalog";
import { mockStores } from "./mockStores";

const catalog = mockProductCatalog;

const heroSlides: HeroSlide[] = [
  { id: "fast-gifts", headline: "Last gifts, fast gifts", supportingText: "There's still time to find something special.", imageUrl: mockPhotographUrl("hero-gifts", 1600, 760), callToActionLabel: "Shop now", callToActionHref: "/campaigns/gifts" },
  { id: "owambe-edit", headline: "The Owambe style edit", supportingText: "From aso-ebi statements to everyday staples.", imageUrl: mockPhotographUrl("hero-style", 1600, 760), callToActionLabel: "Shop now", callToActionHref: "/categories/women" },
  { id: "all-about-you", headline: "Kobbi is all about you", supportingText: "All the stores you love. Every order tracked. Every store cart, deal, and save. All in one place.", imageUrl: mockPhotographUrl("hero-about", 1600, 760), callToActionLabel: "Shop now", callToActionHref: "/deals" },
];

const storeCarts: StoreCartSummary[] = [
  {
    store: mockStores.glowLagos,
    subtotal: { amountMinor: catalog["eyeshadow-palette"].price.amountMinor + catalog["red-lipstick"].price.amountMinor, currency: "NGN" },
    itemCount: 2,
    items: [catalog["eyeshadow-palette"], catalog["red-lipstick"]],
  },
];

const sponsoredProduct = createMockProduct({ key: "sponsored-sequin-gown", imagePath: "womens-dresses/marni-red-&-black-suit", title: "Red and Black Tailored Suit", storeName: "Adire Atelier", priceMinor: 28800000, rating: 4.7, reviewCount: 52, isSponsored: true });

const spotlightGroups: SpotlightGroup[] = [
  { curationSlug: "owambe-ready-looks", curationTitle: "Owambe-ready looks", curationImageUrl: mockPhotographUrl("spotlight-owambe", 600, 600), products: [catalog["corset-skirt"], catalog["golden-shoes"], catalog["crystal-earring"], catalog["blue-handbag"], sponsoredProduct] },
  { curationSlug: "evening-scents", curationTitle: "Evening scents", curationImageUrl: mockPhotographUrl("spotlight-scents", 600, 600), products: [catalog["ck-one"], catalog["gucci-bloom"], catalog["shea-body-wash"], catalog["face-lotion"], catalog["coco-noir"]] },
  { curationSlug: "desk-and-den", curationTitle: "Desk and den refresh", curationImageUrl: mockPhotographUrl("spotlight-den", 600, 600), products: [catalog["table-lamp"], catalog["photo-frame"], catalog["plant-pot"], catalog["showpiece-plant"], catalog["conference-chair"]] },
];

const discoverHeadlineImages: DiscoverHeadlineImage[] = [
  { imageUrl: catalog["red-lipstick"].imageUrl, description: "Red lipstick" },
  { imageUrl: catalog["air-jordan"].imageUrl, description: "Red and black sneaker" },
  { imageUrl: catalog["honey-jar"].imageUrl, description: "Jar of honey" },
];

function createCollection(slug: string, title: string, description: string, thumbnails: (keyof typeof catalog)[]): CuratedCollection {
  return { slug, title, description, imageUrl: mockPhotographUrl(`collection-${slug}`, 660, 1000), thumbnailUrls: thumbnails.map((key) => catalog[key].imageUrl) };
}

const curatedCollections: CuratedCollection[] = [
  createCollection("polished-evening-fits", "Polished evening fits", "Sequin gowns, structured bags, and gold heels.", ["black-gown", "blue-handbag", "golden-shoes"]),
  createCollection("watch-edit", "The watch edit", "Leather straps, steel divers, and moonphases.", ["leather-watch", "submariner", "longines-watch"]),
  createCollection("makeup-touch-ups", "Makeup touch-ups", "Mascara, matte reds, and setting powder.", ["essence-mascara", "red-lipstick", "powder-canister"]),
  createCollection("game-day", "Game day kit", "Footballs, rackets, and recovery protein.", ["football", "tennis-racket", "protein-powder"]),
  createCollection("pantry-staples", "Pantry staples", "Rice, oil, honey, and morning coffee.", ["rice", "cooking-oil", "nescafe-coffee"]),
  createCollection("sunny-days", "Sunny day shades", "Aviators, round tints, and squares.", ["classic-sunglasses", "green-glasses", "black-sunglasses"]),
  createCollection("cosy-corners", "Cosy corners", "Swing chairs, lamps, and terracotta.", ["decoration-swing", "table-lamp", "plant-pot"]),
  createCollection("kitchen-upgrade", "Kitchen upgrade", "Woks, blenders, and spice racks.", ["wok", "blender", "spice-rack"]),
];

export const marketplaceHomeMock: MarketplaceHome = {
  heroSlides,
  storeCarts,
  trendingStores: mockTrendingStores,
  categoryProductGroups: mockCategoryProductGroups,
  categoryStoreRail: mockHomeCategoryStoreRail,
  spotlightGroups,
  discoverHeadlineImages,
  curatedCollections,
};
