export class SellerProductsError extends Error {
  constructor(readonly httpStatusCode: 403 | 404) {
    super(httpStatusCode === 403 ? "You cannot manage drafts for this store." : "Draft not found.");
  }
}
