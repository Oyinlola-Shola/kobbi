import { mockProductImageUrl } from "@/features/products/mocks/mockImageUrls";
import type { MarketplaceCategory } from "../types/discoveryTypes";

function createMockCategory(slug: string, name: string, imagePath: string, tileColor: string, isCampaign = false): MarketplaceCategory {
  return { slug, name, thumbnailUrl: mockProductImageUrl(imagePath), href: isCampaign ? "/deals" : `/categories/${slug}`, isCampaign, tileColor };
}

export const mockMarketplaceCategories: MarketplaceCategory[] = [
  createMockCategory("holiday-sale", "Holiday Sale", "womens-bags/prada-women-bag", "#9c1c28", true),
  createMockCategory("beauty", "Beauty", "beauty/red-lipstick", "#b4546f"),
  createMockCategory("women", "Women", "womens-dresses/dress-pea", "#3c4b8c"),
  createMockCategory("men", "Men", "mens-shirts/man-plaid-shirt", "#2f4858"),
  createMockCategory("baby-and-toddler", "Baby & toddler", "tops/girl-summer-dress", "#c27c4a"),
  createMockCategory("sporting-goods", "Sporting goods", "sports-accessories/football", "#1f6f4a"),
  createMockCategory("fitness-and-nutrition", "Fitness & nutrition", "groceries/protein-powder", "#4b7a2a"),
  createMockCategory("food-and-drinks", "Food & drinks", "groceries/honey-jar", "#a4501f"),
  createMockCategory("toys-and-games", "Toys & games", "sports-accessories/volleyball", "#7a3fa0"),
  createMockCategory("pet-supplies", "Pet supplies", "groceries/dog-food", "#6b5a3a"),
  createMockCategory("home", "Home", "home-decoration/table-lamp", "#2d6a4f"),
];

export const mockSearchHints = ["What are you shopping for?", "Start with a store", "Search for products", "Start with a category", "Look up a style"];
