export class MockDashboardAccessError extends Error {
  constructor(readonly httpStatusCode: 403 | 404) {
    super(httpStatusCode === 404 ? "This demo store does not exist." : "This demo store is not available to the signed-in seller.");
  }
}
