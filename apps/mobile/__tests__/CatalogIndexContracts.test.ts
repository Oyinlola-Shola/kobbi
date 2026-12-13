import { isCatalogIndex } from "@kobbi/api-contracts";

describe("Public catalogue index response", () => {
  it("accepts store-scoped product identifiers and empty inventories", () => {
    expect(isCatalogIndex({ storeSlugs: [], products: [], categorySlugs: [] })).toBe(true);
    expect(isCatalogIndex({ storeSlugs: ["store"], products: [{ storeSlug: "store", productSlug: "product" }], categorySlugs: ["beauty"] })).toBe(true);
  });

  it("rejects incomplete product records and empty slugs", () => {
    expect(isCatalogIndex({ storeSlugs: ["store"], products: [{ productSlug: "product" }], categorySlugs: [] })).toBe(false);
    expect(isCatalogIndex({ storeSlugs: [" "], products: [], categorySlugs: [] })).toBe(false);
  });

  it("rejects malformed and missing index collections", () => {
    expect(isCatalogIndex({ storeSlugs: [], products: null, categorySlugs: [] })).toBe(false);
    expect(isCatalogIndex({ products: [], categorySlugs: [] })).toBe(false);
  });
});
