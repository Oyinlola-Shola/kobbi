import { listAllMockProducts, listMockProductsForStore } from "@/features/products/api/getMockProducts";
import { listMockStores } from "@/features/stores/api/getMockStores";
import { mockMarketplaceCategories } from "../mocks/mockMarketplaceCategories";

export type SearchSuggestion = {
  kind: "category" | "store" | "product";
  label: string;
  secondaryLabel: string;
  href: string;
  imageUrl: string | null;
};

const maximumSuggestionsPerKind = 4;

function matchesQuery(text: string, normalizedQuery: string): boolean {
  return normalizedQuery === "" || text.toLowerCase().includes(normalizedQuery);
}

export function searchMockCatalog(query: string, storeSlug: string | null): SearchSuggestion[] {
  const normalizedQuery = query.trim().toLowerCase();
  const products = storeSlug ? listMockProductsForStore(storeSlug) : listAllMockProducts();
  const productSuggestions: SearchSuggestion[] = products
    .filter((product) => matchesQuery(product.title, normalizedQuery))
    .slice(0, normalizedQuery === "" ? 2 : maximumSuggestionsPerKind + 2)
    .map((product) => ({ kind: "product", label: product.title, secondaryLabel: product.storeName, href: `/products/${product.slug}`, imageUrl: product.imageUrl }));
  if (storeSlug) {
    return productSuggestions;
  }
  const categorySuggestions: SearchSuggestion[] = mockMarketplaceCategories
    .filter((category) => !category.isCampaign && matchesQuery(category.name, normalizedQuery))
    .slice(0, maximumSuggestionsPerKind)
    .map((category) => ({ kind: "category", label: category.name, secondaryLabel: "Category", href: category.href, imageUrl: category.thumbnailUrl }));
  const storeSuggestions: SearchSuggestion[] = listMockStores()
    .filter((store) => matchesQuery(store.name, normalizedQuery))
    .slice(0, maximumSuggestionsPerKind)
    .map((store) => ({ kind: "store", label: store.name, secondaryLabel: "Store", href: `/stores/${store.slug}`, imageUrl: store.coverImageUrl }));
  return [...categorySuggestions, ...storeSuggestions, ...productSuggestions];
}
