export class MissingAuthenticationServiceError extends Error {
  constructor() {
    super('HTTP workspaces require an explicit authentication service.');
    this.name = 'MissingAuthenticationServiceError';
  }
}
