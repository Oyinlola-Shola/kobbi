export class MockAuthenticationError extends Error {
  constructor() {
    super('The email or password you entered is incorrect.');
    this.name = 'MockAuthenticationError';
  }
}
