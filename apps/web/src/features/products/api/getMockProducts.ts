import { mockStoreProfiles } from "@/features/stores/mocks/mockStores";
import { mockProductContent } from "../mocks/mockProductContent";
import { mockProductGalleryImageUrl, mockProductImageUrl } from "../mocks/mockImageUrls";
import { mockProductRecords } from "../mocks/mockProductRecords";
import type { MockProductRecord } from "../mocks/mockProductTypes";
import type { ProductDetail, ProductSummary, RatingDistribution } from "../types/productTypes";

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
const recordBySlug = new Map(mockProductRecords.map((record) => [record[0], record]));

function buildRatingDistribution(rating: number): RatingDistribution {
  const fiveStarShare = Math.max(0.5, Math.min(0.94, (rating - 3.6) / 1.4));
  const remainder = 1 - fiveStarShare;
  return [
    { stars: 5, share: fiveStarShare },
    { stars: 4, share: remainder * 0.55 },
    { stars: 3, share: remainder * 0.2 },
    { stars: 2, share: remainder * 0.1 },
    { stars: 1, share: remainder * 0.15 },
  ];
}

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
  return recordBySlug.get(productSlug)?.[4];
}

export function getMockProductDetail(productSlug: string): ProductDetail | undefined {
  const record = recordBySlug.get(productSlug);
  const summary = findMockProduct(productSlug);
  if (!record || !summary) {
    return undefined;
  }
  const [description, reviewRecords] = mockProductContent[productSlug] ?? ["", []];
  const imageFolder = record[4];
  const galleryImageUrls = Array.from({ length: record[5] }, (_, imageIndex) => mockProductGalleryImageUrl(imageFolder, imageIndex + 1));
  const relatedImages = listMockProductsForStore(summary.storeSlug).map((product) => product.imageUrl);
  return {
    ...summary,
    galleryImageUrls,
    demandLabel: (summary.reviewCount ?? 0) >= 1000 ? "300+ bought in past month" : null,
    highlights: [
      ...description.split(/(?<=\.)\s+/).filter(Boolean).slice(0, 3),
      `Sold and shipped by ${summary.storeName}`,
      "Payment is held in escrow until you confirm delivery",
    ],
    description,
    reviews: reviewRecords.map(([reviewerName, rating, comment, reviewedOn]) => ({ reviewerName, rating, title: null, body: comment, reviewedOn })),
    reviewMediaUrls: [...galleryImageUrls, ...relatedImages].slice(0, 12),
    ratingDistribution: buildRatingDistribution(summary.rating ?? 4.5),
  };
}
