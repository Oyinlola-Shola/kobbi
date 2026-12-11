import type { CategoryProductGroup, CategoryStoreRail, ProductSummary, StoreWithPreviewProducts } from "../types/marketplaceHomeTypes";
import { mockProductCatalog, type MockProductKey } from "./mockProductCatalog";
import { mockStores } from "./mockStores";

function pickProducts(keys: MockProductKey[]): ProductSummary[] {
  return keys.map((key) => mockProductCatalog[key]);
}

function createCategoryGroup(categorySlug: string, categoryName: string, featured: MockProductKey, keys: MockProductKey[]): CategoryProductGroup {
  return { categorySlug, categoryName, featuredImageUrl: mockProductCatalog[featured].imageUrl, products: pickProducts(keys) };
}

export const mockTrendingStores: StoreWithPreviewProducts[] = [
  { store: mockStores.glowLagos, previewProducts: pickProducts(["eyeshadow-palette", "red-lipstick"]) },
  { store: mockStores.adireAtelier, previewProducts: pickProducts(["black-gown", "leather-bag"]) },
  { store: mockStores.ekoKicks, previewProducts: pickProducts(["air-jordan", "golden-shoes"]) },
  { store: mockStores.scentOfIbadan, previewProducts: pickProducts(["coco-noir", "gucci-bloom"]) },
  { store: mockStores.kolaTimepieces, previewProducts: pickProducts(["leather-watch", "submariner"]) },
  { store: mockStores.shadeHouse, previewProducts: pickProducts(["classic-sunglasses", "black-sunglasses"]) },
  { store: mockStores.tailorAndThread, previewProducts: pickProducts(["plaid-shirt", "check-shirt"]) },
];

export const mockCategoryProductGroups: CategoryProductGroup[] = [
  createCategoryGroup("beauty", "Beauty", "red-lipstick", ["eyeshadow-palette", "essence-mascara", "shea-body-wash", "coco-noir", "red-nail-polish", "face-lotion", "powder-canister"]),
  createCategoryGroup("women", "Women", "leather-bag", ["black-gown", "corset-skirt", "blue-handbag", "golden-shoes", "crystal-earring", "dress-pea", "tartan-dress"]),
  createCategoryGroup("men", "Men", "air-jordan", ["plaid-shirt", "puma-trainers", "leather-watch", "check-shirt", "black-sunglasses", "short-sleeve-shirt", "longines-watch"]),
  createCategoryGroup("home", "Home", "table-lamp", ["sofa", "plant-pot", "bedside-table", "photo-frame", "decoration-swing", "showpiece-plant", "silver-pot"]),
  createCategoryGroup("fitness-and-nutrition", "Fitness", "protein-powder", ["protein-powder", "basketball", "tennis-racket", "juice", "volleyball", "football", "honey-jar"]),
  createCategoryGroup("sporting-goods", "Sporting goods", "football", ["football", "cricket-bat", "volleyball", "basketball", "tennis-racket", "classic-sunglasses", "puma-trainers"]),
  createCategoryGroup("food-and-drinks", "Food & drinks", "honey-jar", ["rice", "honey-jar", "nescafe-coffee", "cooking-oil", "strawberry", "juice", "spice-rack"]),
  createCategoryGroup("baby-and-toddler", "Baby & toddler", "girl-dress", ["girl-dress", "photo-frame", "strawberry", "juice", "plant-pot", "dog-food", "showpiece-plant"]),
];

export const mockHomeCategoryStoreRail: CategoryStoreRail = {
  categorySlug: "home",
  categoryName: "Home",
  stores: [
    { store: mockStores.ojaHome, previewProducts: pickProducts(["table-lamp", "plant-pot"]) },
    { store: mockStores.lekkiLiving, previewProducts: pickProducts(["sofa", "bedside-table"]) },
    { store: mockStores.abujaKitchen, previewProducts: pickProducts(["wok", "blender"]) },
    { store: mockStores.mamaPutPantry, previewProducts: pickProducts(["honey-jar", "rice"]) },
    { store: mockStores.littleLagos, previewProducts: pickProducts(["girl-dress", "dog-food"]) },
  ],
};
