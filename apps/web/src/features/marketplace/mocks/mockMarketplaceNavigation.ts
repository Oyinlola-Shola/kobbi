import type { MarketplaceCategory } from "../types/marketplaceHomeTypes";
import { mockProductImageUrl } from "./mockImageUrls";

function createMockCategory(slug: string, name: string, imagePath: string, isCampaign = false): MarketplaceCategory {
  const href = isCampaign ? `/campaigns/${slug}` : `/categories/${slug}`;
  return { slug, name, thumbnailUrl: mockProductImageUrl(imagePath), href, isCampaign };
}

export const mockMarketplaceCategories: MarketplaceCategory[] = [
  createMockCategory("holiday-sale", "Holiday Sale", "womens-bags/prada-women-bag", true),
  createMockCategory("gifts", "Gifts", "fragrances/dior-j'adore", true),
  createMockCategory("beauty", "Beauty", "beauty/red-lipstick"),
  createMockCategory("women", "Women", "womens-dresses/dress-pea"),
  createMockCategory("men", "Men", "mens-shirts/man-plaid-shirt"),
  createMockCategory("baby-and-toddler", "Baby & toddler", "tops/girl-summer-dress"),
  createMockCategory("sporting-goods", "Sporting goods", "sports-accessories/football"),
  createMockCategory("fitness-and-nutrition", "Fitness & nutrition", "groceries/protein-powder"),
  createMockCategory("food-and-drinks", "Food & drinks", "groceries/honey-jar"),
  createMockCategory("toys-and-games", "Toys & games", "sports-accessories/volleyball"),
  createMockCategory("pet-supplies", "Pet supplies", "groceries/dog-food"),
  createMockCategory("home", "Home", "home-decoration/table-lamp"),
];

export const mockSearchHints = [
  "What are you shopping for?",
  "Find a store",
  "Search for products",
  "Start with a category",
  "Look up a style",
];

export const mockCartItemCount = 2;
