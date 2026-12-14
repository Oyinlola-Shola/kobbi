export class InvalidWorkspaceResponseError extends Error {
  constructor() {
    super('The workspace API returned an invalid response.');
    this.name = 'InvalidWorkspaceResponseError';
  }
}
