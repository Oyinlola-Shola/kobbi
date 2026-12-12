export class MockCatalogAccessError extends Error {
  constructor(readonly httpStatusCode: 401 | 403) {
    super(httpStatusCode === 401 ? "Sign in to manage this store." : "Only the owner of this store can change how it looks.");
  }
}

export const mockSignedInSellerStoreSlugs = ["adire-atelier", "glow-lagos"];
