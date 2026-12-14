export class WorkspaceConfigurationError extends Error {
  constructor() {
    super('Configure an HTTPS API origin without credentials, path or query parameters.');
    this.name = 'WorkspaceConfigurationError';
  }
}
