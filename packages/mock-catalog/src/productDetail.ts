import type { ProductDetail, RatingDistribution } from "@kobbi/api-contracts";
import { mockProductGalleryImageUrl } from "./imageUrls";
import { mockProductContent } from "./productContent";
import { findMockProduct, listMockProductsForStore, mockProductRecordByIdentifier } from "./products";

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

export function getMockProductDetail(productIdentifier: string): ProductDetail | undefined {
  const record = mockProductRecordByIdentifier.get(productIdentifier);
  const summary = findMockProduct(productIdentifier);
  if (!record || !summary) {
    return undefined;
  }
  const [description, reviewRecords] = mockProductContent[productIdentifier] ?? ["", []];
  const galleryImageUrls = Array.from({ length: record[5] }, (_, imageIndex) => mockProductGalleryImageUrl(record[4], imageIndex + 1));
  const relatedImages = listMockProductsForStore(summary.storeSlug).map((product) => product.imageUrl);
  return {
    ...summary,
    galleryImageUrls,
    demandLabel: (summary.reviewCount ?? 0) >= 1000 ? "300+ bought in past month" : null,
    highlights: [...description.split(/(?<=\.)\s+/).filter(Boolean).slice(0, 3), `Sold and shipped by ${summary.storeName}`, "Payment is held in escrow until you confirm delivery"],
    description,
    reviews: reviewRecords.map(([reviewerName, rating, comment, reviewedOn]) => ({ reviewerName, rating, title: null, body: comment, reviewedOn })),
    reviewMediaUrls: [...galleryImageUrls, ...relatedImages].slice(0, 12),
    ratingDistribution: buildRatingDistribution(summary.rating ?? 4.5),
  };
}
