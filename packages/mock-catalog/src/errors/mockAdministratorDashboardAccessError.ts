export class MockAdministratorDashboardAccessError extends Error {
  readonly httpStatusCode = 403;

  constructor() {
    super("This demo administrator does not have permission to read this dashboard section.");
  }
}
