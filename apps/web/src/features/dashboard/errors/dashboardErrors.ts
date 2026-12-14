export function readDashboardPageErrorMessage(error: unknown): string {
  if (typeof error === "object" && error !== null && "httpStatusCode" in error) {
    if (error.httpStatusCode === 401 || error.httpStatusCode === 403) {
      return "This account cannot read this dashboard. Sign in with an eligible account or contact an administrator.";
    }
    if (error.httpStatusCode === 404) {
      return "This dashboard or store could not be found.";
    }
  }
  return "The dashboard could not load. Check your connection and try again.";
}

export function readDashboardRequestErrorMessage(error: unknown, fallback: string): string {
  return error instanceof Error ? error.message : fallback;
}
