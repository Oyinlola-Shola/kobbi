export class MissingOrderProductError extends Error {
  constructor(productIdentifier: string) {
    super(`The order fixture references an unavailable product: ${productIdentifier}`);
    this.name = "MissingOrderProductError";
  }
}
