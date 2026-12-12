export function readRedirectPathAfterAuthentication(): string {
  const requestedPath = new URLSearchParams(window.location.search).get("next");
  if (!requestedPath || !requestedPath.startsWith("/") || requestedPath.startsWith("//") || requestedPath.startsWith("/\\")) {
    return "/";
  }
  return requestedPath;
}
