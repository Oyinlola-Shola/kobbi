export class SellerProductsUnavailableError extends Error {
  constructor() {
    super('Seller product management is unavailable in connected mode.');
  }
}
