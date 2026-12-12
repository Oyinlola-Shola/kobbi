import type { ProductSummary } from "@kobbi/api-contracts";
import { mockProductImageUrl } from "./imageUrls";
import type { MockProductRecord } from "./mockRecordTypes";
import { mockProductRecords } from "./productRecords";
import { mockStoreProfiles } from "./stores";

const mockCurrency = "NGN";
const storeNameBySlug = new Map(mockStoreProfiles.map((store) => [store.slug, store.name]));

export function buildMockProductIdentifier(storeSlug: string, productSlug: string): string {
  return `${storeSlug}/${productSlug}`;
}

function buildProductSummary(record: MockProductRecord): ProductSummary {
  const [slug, storeSlug, categorySlug, title, imageFolder, , priceMinor, compareAtPriceMinor, rating, reviewCount, stockQuantity] = record;
  const discountPercentage = compareAtPriceMinor ? Math.round((1 - priceMinor / compareAtPriceMinor) * 100) : 0;
  return {
    id: buildMockProductIdentifier(storeSlug, slug),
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
export const mockProductRecordByIdentifier = new Map(mockProductRecords.map((record) => [buildMockProductIdentifier(record[1], record[0]), record]));

export function listAllMockProducts(): ProductSummary[] {
  return allProductSummaries;
}

export function findMockProduct(productIdentifier: string): ProductSummary | undefined {
  return allProductSummaries.find((product) => product.id === productIdentifier);
}

export function findMockProductInStore(storeSlug: string, productSlug: string): ProductSummary | undefined {
  return findMockProduct(buildMockProductIdentifier(storeSlug, productSlug));
}

export function listMockProductsForStore(storeSlug: string): ProductSummary[] {
  return allProductSummaries.filter((product) => product.storeSlug === storeSlug);
}

export function listMockProductsForCategory(categorySlug: string): ProductSummary[] {
  return allProductSummaries.filter((product) => product.categorySlug === categorySlug);
}

export function findMockProductImageFolder(productIdentifier: string): string | undefined {
  return mockProductRecordByIdentifier.get(productIdentifier)?.[4];
}

export function pickMockSceneryProducts(): ProductSummary[] {
  const sceneryProductCount = 9;
  const step = Math.max(1, Math.floor(allProductSummaries.length / sceneryProductCount));
  return allProductSummaries.filter((_, productIndex) => productIndex % step === 0).slice(0, sceneryProductCount);
}
