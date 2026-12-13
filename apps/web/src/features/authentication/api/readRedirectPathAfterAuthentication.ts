export function readRedirectPathAfterAuthentication(fallbackPath = "/"): string {
  const requestedPath = new URLSearchParams(window.location.search).get("next");
  if (!requestedPath || !requestedPath.startsWith("/") || requestedPath.startsWith("//") || requestedPath.startsWith("/\\")) {
    return fallbackPath;
  }
  return requestedPath;
}
