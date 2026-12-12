import type { SearchSuggestion } from "@kobbi/api-contracts";
import { mockMarketplaceCategories } from "./categories";
import { listAllMockProducts, listMockProductsForStore } from "./products";
import { listMockStores } from "./storeQueries";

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
    .map((product) => ({ kind: "product", label: product.title, secondaryLabel: product.storeName, href: `/${product.storeSlug}/${product.slug}`, imageUrl: product.imageUrl }));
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
