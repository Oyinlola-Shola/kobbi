import { mockStoreProfiles } from "@/features/stores/mocks/mockStores";
import { mockProductImageUrl } from "../mocks/mockImageUrls";
import { mockProductRecords } from "../mocks/mockProductRecords";
import type { MockProductRecord } from "../mocks/mockProductTypes";
import type { ProductSummary } from "../types/productTypes";

const mockCurrency = "NGN";
const storeNameBySlug = new Map(mockStoreProfiles.map((store) => [store.slug, store.name]));

function buildProductSummary(record: MockProductRecord): ProductSummary {
  const [slug, storeSlug, categorySlug, title, imageFolder, , priceMinor, compareAtPriceMinor, rating, reviewCount, stockQuantity] = record;
  const discountPercentage = compareAtPriceMinor ? Math.round((1 - priceMinor / compareAtPriceMinor) * 100) : 0;
  return {
    id: `mock-${slug}`,
    slug,
    title,
    imageUrl: mockProductImageUrl(imageFolder),
    storeSlug,
    storeName: storeNameBySlug.get(storeSlug) ?? storeSlug,
    categorySlug,
    price: { amountMinor: priceMinor, currency: mockCurrency },
    compareAtPrice: compareAtPriceMinor ? { amountMinor: compareAtPriceMinor, currency: mockCurrency } : null,
    discountLabel: discountPercentage > 0 ? `${discountPercentage}% off` : null,
    rating,
    reviewCount,
    isSponsored: false,
    isInStock: stockQuantity > 5,
  };
}

const allProductSummaries = mockProductRecords.map(buildProductSummary);
export const mockProductRecordBySlug = new Map(mockProductRecords.map((record) => [record[0], record]));

export function listAllMockProducts(): ProductSummary[] {
  return allProductSummaries;
}

export function findMockProduct(productSlug: string): ProductSummary | undefined {
  return allProductSummaries.find((product) => product.slug === productSlug);
}

export function pickMockProducts(productSlugs: string[]): ProductSummary[] {
  return productSlugs.map((productSlug) => findMockProduct(productSlug)).filter((product): product is ProductSummary => product !== undefined);
}

export function listMockProductsForStore(storeSlug: string): ProductSummary[] {
  return allProductSummaries.filter((product) => product.storeSlug === storeSlug);
}

export function listMockProductsForCategory(categorySlug: string): ProductSummary[] {
  return allProductSummaries.filter((product) => product.categorySlug === categorySlug);
}

export function findMockProductImageFolder(productSlug: string): string | undefined {
  return mockProductRecordBySlug.get(productSlug)?.[4];
}

export function pickMockSceneryProducts(): ProductSummary[] {
  const sceneryProductCount = 9;
  const step = Math.max(1, Math.floor(allProductSummaries.length / sceneryProductCount));
  return allProductSummaries.filter((_, productIndex) => productIndex % step === 0).slice(0, sceneryProductCount);
}
