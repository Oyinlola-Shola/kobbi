export type MockProductRecord = [
  slug: string,
  storeSlug: string,
  categorySlug: string,
  title: string,
  imageFolder: string,
  imageCount: number,
  priceMinor: number,
  compareAtPriceMinor: number,
  rating: number,
  reviewCount: number,
  stockQuantity: number,
];

export type MockReviewRecord = [reviewerName: string, rating: number, comment: string, reviewDate: string];

export type MockProductContent = [description: string, reviews: MockReviewRecord[]];
