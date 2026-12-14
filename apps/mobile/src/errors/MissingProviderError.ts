export class MissingProviderError extends Error {
  constructor(providerName: string) {
    super(`This operation requires ${providerName}.`);
    this.name = 'MissingProviderError';
  }
}
