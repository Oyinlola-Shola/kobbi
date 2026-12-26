import type { SponsoredPlacement } from "./advertising";
import type { ProductSummary } from "./catalog";

export type ExploreFeedRequest = {
  cursor: string | null;
  followedStoreSlugs: string[];
  recentSearches: string[];
};

export type ExploreFeedPage = { products: ProductSummary[]; nextCursor: string | null; sponsored?: SponsoredPlacement[] };

export interface ExploreFeedApi {
  getExploreFeed(request: ExploreFeedRequest): Promise<ExploreFeedPage>;
}

export const exploreFeedEndpoint = "/discovery/feed";

export type DiscoveryFeedQuery = { cursor?: string | null; perPage?: number };
export type DiscoverySearchOptInRequest = { searchOptIn: boolean };
export type DiscoverySearchActivityRequest = { query: string };
