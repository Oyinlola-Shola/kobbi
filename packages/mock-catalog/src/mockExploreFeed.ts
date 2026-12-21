import type { ExploreFeedApi, ExploreFeedRequest, ProductSummary } from "@kobbi/api-contracts";
import { exploreFeedFollowedStoreWeight, exploreFeedPageSize } from "./constants";
import { listAllMockProducts } from "./products";

function relevance(product: ProductSummary, request: ExploreFeedRequest): number {
  const searchableText = `${product.title} ${product.storeName} ${(product.categorySlug ?? "").replace(/-/g, " ")}`.toLowerCase();
  const matchedSearches = request.recentSearches.filter((search) => searchableText.includes(search.toLowerCase())).length;
  return (request.followedStoreSlugs.includes(product.storeSlug) ? exploreFeedFollowedStoreWeight : 0) + matchedSearches;
}

export function createMockExploreFeedApi(): ExploreFeedApi {
  return {
    getExploreFeed: async (request) => {
      const offset = request.cursor === null ? 0 : Number(request.cursor);
      if (!Number.isSafeInteger(offset) || offset < 0) {
        throw new Error("Invalid explore feed cursor.");
      }
      const ranked = listAllMockProducts().map((product, index) => ({ product, index, score: relevance(product, request) }))
        .sort((left, right) => right.score - left.score || left.index - right.index);
      const products = ranked.slice(offset, offset + exploreFeedPageSize).map((entry) => entry.product);
      return { products, nextCursor: offset + products.length < ranked.length ? String(offset + products.length) : null };
    },
  };
}
